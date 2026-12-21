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

namespace Tobento\Service\Cart\Token;

use DateTimeInterface;
use Psr\Clock\ClockInterface;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Clock\SystemClock;

/**
 * CartIdTokenStorage: stores nothing, the token id is the cart id.
 *
 * For the cookie or session storage, where a cart is only reachable with the visitor's own cookie or
 * session, so the cart id gives no more access than these. With the repository storage use a real
 * token storage, as it keeps the cart id secret and tokens can be deleted on their own.
 */
class CartIdTokenStorage implements TokenStorageInterface
{
    /**
     * Create a new CartIdTokenStorage.
     *
     * @param ClockInterface $clock
     */
    public function __construct(
        protected ClockInterface $clock = new SystemClock(),
    ) {}

    /**
     * Returns token storage name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'cartid';
    }

    /**
     * Returns the token.
     *
     * @param string $id
     * @return CartTokenInterface
     * @throws TokenNotFoundException If the id is empty.
     */
    public function fetchToken(string $id): CartTokenInterface
    {
        if (trim($id) === '') {
            throw new TokenNotFoundException('Invalid id');
        }

        return new CartToken(
            id: $id,
            cartId: $id,
            issuedBy: static::class,
            issuedAt: $this->clock->now(),
        );
    }

    /**
     * Create a new token.
     *
     * @param string $cartId The id of the cart the token gives access to.
     * @param null|DateTimeInterface $issuedAt
     * @param null|DateTimeInterface $expiresAt
     * @return CartTokenInterface
     */
    public function createToken(
        string $cartId,
        null|DateTimeInterface $issuedAt = null,
        null|DateTimeInterface $expiresAt = null,
    ): CartTokenInterface {
        return new CartToken(
            id: $cartId,
            cartId: $cartId,
            issuedBy: static::class,
            issuedAt: $issuedAt ?: $this->clock->now(),
            expiresAt: $expiresAt,
        );
    }

    /**
     * Delete the specified token: nothing is stored.
     *
     * @param CartTokenInterface $token
     * @return void
     */
    public function deleteToken(CartTokenInterface $token): void
    {
        //
    }
}