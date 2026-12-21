<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\Service\Cart;

use Psr\Clock\ClockInterface;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\InvalidTokenException;
use Tobento\Service\Cart\Exception\TokenException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CartTokenInterface;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\SystemClock;

/**
 * The cart of the current visitor: started by its token, loaded on first use and persisted
 * after the response, e.g. by the cart middleware.
 */
class CurrentCart implements CurrentCartInterface
{
    /**
     * @var null|string The token id to load the cart by.
     */
    protected null|string $tokenId = null;

    /**
     * @var bool
     */
    protected bool $loaded = false;

    /**
     * @var null|CartInterface
     */
    protected null|CartInterface $cart = null;

    /**
     * @var null|CartTokenInterface
     */
    protected null|CartTokenInterface $token = null;

    /**
     * @var null|CartTokenInterface The token deleted or unknown, to be removed.
     */
    protected null|CartTokenInterface $closedToken = null;

    /**
     * @var bool
     */
    protected bool $saved = false;

    /**
     * @var null|CartInterface The stored cart to delete, null if none.
     */
    protected null|CartInterface $deletedCart = null;

    /**
     * Create a new CurrentCart.
     *
     * @param StorageInterface $storage The cart storage.
     * @param TokenStorageInterface $tokenStorage
     * @param null|int $tokenLifetime The seconds a new token is valid, null for no expiry.
     * @param ClockInterface $clock
     */
    public function __construct(
        protected StorageInterface $storage,
        protected TokenStorageInterface $tokenStorage,
        protected null|int $tokenLifetime = null,
        protected ClockInterface $clock = new SystemClock(),
    ) {}

    /**
     * Starts the request with its token id, null if none: without the cart of a previous request,
     * e.g. on a long-running server. The token and the cart are loaded on first use.
     * Used by the cart middleware.
     *
     * @param null|string $tokenId
     * @return void
     */
    public function start(null|string $tokenId): void
    {
        $this->tokenId = $tokenId;
        $this->loaded = false;
        $this->cart = null;
        $this->token = null;
        $this->closedToken = null;
        $this->deletedCart = null;
        $this->saved = false;
    }

    /**
     * Returns the cart, a new empty cart if the visitor has none yet. A new cart is stored only when saved.
     *
     * @return CartInterface
     * @throws TokenException Other token exceptions, e.g. of the repository.
     */
    public function cart(): CartInterface
    {
        $this->load();

        if (is_null($this->cart)) {
            $this->cart = $this->storage->createCart();
        }

        return $this->cart;
    }

    /**
     * Sets the changed cart, stored after the response.
     *
     * @param CartInterface $cart
     * @return static $this
     */
    public function save(CartInterface $cart): static
    {
        $this->load();
        $this->cart = $cart;
        $this->saved = true;
        return $this;
    }

    /**
     * Deletes the cart and its token after the response, e.g. after the order.
     * Afterwards, cart() returns a new empty cart.
     *
     * @return static $this
     */
    public function delete(): static
    {
        $this->load();

        // only a stored cart has a token:
        if (!is_null($this->token)) {
            $this->deletedCart = $this->cart;
            $this->closedToken = $this->token;
            $this->token = null;
        }

        $this->cart = null;
        $this->saved = false;
        return $this;
    }

    /**
     * Returns the token the cart was found by, null if none.
     *
     * @return null|CartTokenInterface
     */
    public function token(): null|CartTokenInterface
    {
        $this->load();
        return $this->token;
    }

    /**
     * Persists the cart if it was used: deletes it, or stores a saved cart. Returns the token to commit,
     * new if none or for another cart, and the token to remove, e.g. deleted or unknown.
     * Used by the cart middleware.
     *
     * @return PersistResultInterface
     * @throws CartExceptionInterface If storing or deleting the cart or its token fails.
     */
    public function persist(): PersistResultInterface
    {
        if (!$this->loaded) {
            return new PersistResult();
        }

        if (!is_null($this->deletedCart)) {
            $this->storage->deleteCart($this->deletedCart);
            $this->deletedCart = null;

            // the token of the deleted cart, see delete():
            if (!is_null($this->closedToken)) {
                $this->tokenStorage->deleteToken($this->closedToken);
            }
        }

        if (is_null($this->cart)) {
            return new PersistResult(tokenToRemove: $this->closedToken);
        }

        if ($this->saved) {
            $this->cart = $this->storage->updateCart($this->cart);
        } elseif (is_null($this->token)) {
            // a new cart not saved is not stored.
            return new PersistResult(tokenToRemove: $this->closedToken);
        }

        if (
            is_null($this->token)
            || $this->token->cartId() !== $this->cart->id()
        ) {
            if (!is_null($this->token)) {
                $this->tokenStorage->deleteToken($this->token);
            }

            $this->token = $this->tokenStorage->createToken(
                cartId: $this->cart->id(),
                expiresAt: is_null($this->tokenLifetime)
                    ? null
                    : $this->clock->now()->modify(sprintf('+%d seconds', $this->tokenLifetime)),
            );
        }

        return new PersistResult(tokenToCommit: $this->token, tokenToRemove: $this->closedToken);
    }

    /**
     * Loads the token and the cart once. An unknown or expired token or cart gives no cart,
     * the token is then closed.
     *
     * @return void
     * @throws TokenException Other token exceptions, e.g. of the repository.
     */
    protected function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;

        if (is_null($this->tokenId)) {
            return;
        }

        $token = null;

        try {
            $token = $this->tokenStorage->fetchToken($this->tokenId);
            $this->cart = $this->storage->fetchCart($token->cartId());
            $this->token = $token;

            // stored again without the items dropped when loading, e.g. no longer available:
            if ($this->cart->droppedItems()->count() > 0) {
                $this->saved = true;
            }
        } catch (TokenNotFoundException $e) {
            $this->closedToken = $this->createClosedToken($this->tokenId);
        } catch (InvalidTokenException $e) {
            // expired or invalid: an expired token is deleted by the token storage.
            $this->closedToken = $e->token() ?? $this->createClosedToken($this->tokenId);
        } catch (CartNotFoundException | CartExpiredException $e) {
            if (!is_null($token)) {
                $this->tokenStorage->deleteToken($token);
            }

            $this->closedToken = $token ?? $this->createClosedToken($this->tokenId);
        }
    }

    /**
     * Returns a token for the specified id, e.g. to remove an unknown token.
     *
     * @param string $tokenId
     * @return CartTokenInterface
     */
    protected function createClosedToken(string $tokenId): CartTokenInterface
    {
        return new CartToken(
            id: $tokenId,
            cartId: $tokenId,
            issuedBy: static::class,
            issuedAt: $this->clock->now(),
        );
    }
}