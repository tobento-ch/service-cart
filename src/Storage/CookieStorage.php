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

namespace Tobento\Service\Cart\Storage;

use Psr\Clock\ClockInterface;
use Throwable;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\CartStorageException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Clock\SystemClock;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValuesInterface;

/**
 * Stores one cart in a cookie, e.g. for a shop without a database: nothing is stored on the server.
 *
 * Encrypt the cookie with the CookiesProcessor of the app (do not whitelist the cookie name).
 * A cookie holds about 4 KB, so a larger cart throws a CartStorageException; encryption makes the value longer.
 */
class CookieStorage implements StorageInterface
{
    /**
     * @var null|array<array-key, mixed> The cart written in this request, as the incoming cookie values are not changed.
     */
    protected null|array $written = null;

    /**
     * @var bool If the cart was deleted in this request.
     */
    protected bool $deleted = false;

    /**
     * Create a new CookieStorage.
     *
     * @param CookieValuesInterface $values The incoming cookie values.
     * @param CookiesInterface $cookies The outgoing cookies.
     * @param CartFactoryInterface $cartFactory
     * @param null|int $lifetime The seconds a cart is kept after its last update, also the cookie lifetime;
     *   null for a cookie until the browser is closed.
     * @param ClockInterface $clock
     * @param string $cookieName
     * @param positive-int $maxBytes The maximum bytes of the cart JSON, before encryption.
     * @param string $name
     * @throws InvalidArgumentException If the lifetime is negative or the cookie name empty.
     */
    public function __construct(
        protected CookieValuesInterface $values,
        protected CookiesInterface $cookies,
        protected CartFactoryInterface $cartFactory,
        protected null|int $lifetime = null,
        protected ClockInterface $clock = new SystemClock(),
        protected string $cookieName = 'cart',
        protected int $maxBytes = 3000,
        protected string $name = 'cookie',
    ) {
        if ($lifetime !== null && $lifetime < 0) {
            throw new InvalidArgumentException('Cart lifetime must not be negative');
        }

        if (trim($cookieName) === '') {
            throw new InvalidArgumentException('Cart cookie name must not be empty');
        }
    }

    /**
     * Returns a new instance with the specified clock, e.g. to move the time in tests.
     *
     * @param ClockInterface $clock
     * @return static
     */
    public function withClock(ClockInterface $clock): static
    {
        $new = clone $this;
        $new->clock = $clock;
        return $new;
    }

    /**
     * Returns the storage name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the cart with the specified id.
     *
     * @param string $id
     * @return CartInterface
     * @throws CartStorageException If the cart is not found, e.g. the cookie holds another cart or invalid data, or is expired: the expired cart is deleted.
     */
    public function fetchCart(string $id): CartInterface
    {
        $data = $this->stored();

        if ($data === null || ($data['id'] ?? null) !== $id) {
            throw new CartNotFoundException($id);
        }

        try {
            $cart = $this->cartFactory->createCartFromArray($data);
        } catch (Throwable $e) {
            throw new CartNotFoundException($id, previous: $e);
        }

        if ($this->expired($cart)) {
            $this->deleteCart($cart);
            throw new CartExpiredException($id);
        }

        return $cart;
    }

    /**
     * Returns a new, empty cart with a random id, created now. It is stored by updateCart().
     *
     * @return CartInterface
     */
    public function createCart(): CartInterface
    {
        return $this->cartFactory->createCart(id: $this->randomHash(32), createdAt: $this->clock->now());
    }

    /**
     * Stores the specified cart and returns it, with the updated date set if its data changed.
     *
     * @param CartInterface $cart
     * @return CartInterface
     * @throws CartStorageException If the cart is too large for a cookie.
     */
    public function updateCart(CartInterface $cart): CartInterface
    {
        $stored = $this->stored();

        if (
            $stored === null
            || ($stored['id'] ?? null) !== $cart->id()
            || $this->withoutDates($stored) !== $this->withoutDates($cart->toArray())
        ) {
            $cart = $cart->withUpdatedAt($this->clock->now());
        }

        $this->store($cart);
        return $cart;
    }

    /**
     * Deletes the specified cart.
     *
     * @param CartInterface $cart
     * @return void
     */
    public function deleteCart(CartInterface $cart): void
    {
        if (($this->stored()['id'] ?? null) !== $cart->id()) {
            return;
        }

        $this->cookies->clear(name: $this->cookieName);
        $this->written = null;
        $this->deleted = true;
    }

    /**
     * Returns the stored cart data, null if none or invalid.
     *
     * @return null|array<array-key, mixed>
     */
    protected function stored(): null|array
    {
        if ($this->deleted) {
            return null;
        }

        if ($this->written !== null) {
            return $this->written;
        }

        $value = $this->values->get($this->cookieName);

        if (!is_string($value) || $value === '') {
            return null;
        }

        $data = json_decode($value, true);

        return is_array($data) ? $data : null;
    }

    /**
     * Stores the specified cart in the outgoing cookie.
     *
     * @param CartInterface $cart
     * @return void
     * @throws CartStorageException If the cart is too large for a cookie.
     */
    protected function store(CartInterface $cart): void
    {
        $json = json_encode($cart);

        if (!is_string($json) || strlen($json) > $this->maxBytes) {
            throw new CartStorageException(sprintf(
                'Cart [%s] is too large for a cookie (max %d bytes)',
                $cart->id(),
                $this->maxBytes,
            ));
        }

        if ($this->cookies->get($this->cookieName) !== null) {
            // written before in this request: replace it.
            $this->cookies->clear(name: $this->cookieName);
        }

        $this->cookies->add(name: $this->cookieName, value: $json, lifetime: $this->lifetime);
        $this->written = $cart->toArray();
        $this->deleted = false;
    }

    /**
     * Returns true if the cart is expired, otherwise false.
     *
     * @param CartInterface $cart
     * @return bool
     */
    protected function expired(CartInterface $cart): bool
    {
        if ($this->lifetime === null) {
            return false;
        }

        return $cart->updatedAt()->modify(sprintf('+%d seconds', $this->lifetime)) < $this->clock->now();
    }

    /**
     * Returns the stored cart data without the dates, for comparing.
     *
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    protected function withoutDates(array $data): array
    {
        unset($data['created_at'], $data['updated_at']);
        return $data;
    }

    /**
     * Create a rand hash.
     *
     * @param positive-int $length
     * @return string
     */
    protected function randomHash(int $length): string
    {
        return substr(bin2hex(random_bytes($length)), 0, $length);
    }
}