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
use Tobento\Service\Cart\Exception\TokenException;

/**
 * TokenStorageInterface
 */
interface TokenStorageInterface
{
    /**
     * Returns token storage name.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns the token.
     *
     * @param string $id
     * @return CartTokenInterface
     * @throws TokenException If token is not found, is expired or for any reason invalid.
     */
    public function fetchToken(string $id): CartTokenInterface;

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
    ): CartTokenInterface;

    /**
     * Delete the specified token.
     *
     * @param CartTokenInterface $token
     * @return void
     */
    public function deleteToken(CartTokenInterface $token): void;
}