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
use Tobento\Service\Cart\Exception\InvalidTokenException;
use Tobento\Service\Cart\Exception\TokenException;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Clock\SystemClock;

/**
 * Stores the tokens in memory, e.g. for tests or a cart used within one request.
 */
class InMemoryTokenStorage implements TokenStorageInterface
{
    /**
     * Create a new InMemoryTokenStorage.
     *
     * @param ClockInterface $clock
     * @param array<string, CartTokenInterface> $tokens
     */
    public function __construct(
        protected ClockInterface $clock = new SystemClock(),
        protected array $tokens = [],
    ) {}

    /**
     * Returns a new instance with the specified clock.
     *
     * @param ClockInterface $clock
     * @return static
     */
    public function withClock(ClockInterface $clock): static
    {
        return new static($clock, $this->tokens);
    }

    /**
     * Returns token storage name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'inmemory';
    }

    /**
     * Returns the token.
     *
     * @param string $id
     * @return CartTokenInterface
     * @throws TokenException If token is not found, is expired or for any reason invalid.
     */
    public function fetchToken(string $id): CartTokenInterface
    {
        if (!array_key_exists($id, $this->tokens)) {
            throw new TokenNotFoundException('Data not found');
        }

        $token = $this->tokens[$id];

        if (!hash_equals($token->id(), $id)) {
            throw new InvalidTokenException(message: 'Invalid token id', token: $token);
        }

        if (
            !is_null($token->expiresAt())
            && $token->expiresAt() < $this->clock->now()
        ) {
            $this->deleteToken($token);
            throw new TokenExpiredException(token: $token);
        }

        return $token;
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
        $token = new CartToken(
            id: $this->randomHash(128),
            cartId: $cartId,
            issuedBy: static::class,
            issuedAt: $issuedAt ?: $this->clock->now(),
            expiresAt: $expiresAt,
        );

        $this->tokens[$token->id()] = $token;

        return $token;
    }

    /**
     * Delete the specified token.
     *
     * @param CartTokenInterface $token
     * @return void
     */
    public function deleteToken(CartTokenInterface $token): void
    {
        unset($this->tokens[$token->id()]);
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