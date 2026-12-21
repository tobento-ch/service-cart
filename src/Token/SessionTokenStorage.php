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
use Throwable;
use Tobento\Service\Cart\Exception\InvalidTokenException;
use Tobento\Service\Cart\Exception\TokenException;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Clock\SystemClock;
use Tobento\Service\Session\SessionInterface;

/**
 * SessionTokenStorage: one token per session. The session id is not regenerated,
 * as a cart token is no login; the session is started and saved by the app.
 */
class SessionTokenStorage implements TokenStorageInterface
{
    /**
     * The session key.
     */
    protected const string SESSION_KEY = '_cartToken';

    /**
     * Create a new SessionTokenStorage.
     *
     * @param SessionInterface $session
     * @param ClockInterface $clock
     */
    public function __construct(
        protected SessionInterface $session,
        protected ClockInterface $clock = new SystemClock(),
    ) {}

    /**
     * Returns a new instance with the specified clock.
     *
     * @param ClockInterface $clock
     * @return static
     */
    public function withClock(ClockInterface $clock): static
    {
        return new static($this->session, $clock);
    }

    /**
     * Returns token storage name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'session';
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
        if (! $this->session->has(key: static::SESSION_KEY)) {
            // throws if session has expired as session is empty.
            throw new TokenNotFoundException('Data not found');
        }

        $data = $this->session->get(key: static::SESSION_KEY);

        try {
            $token = CartToken::fromJsonString($data);
        } catch (Throwable $e) {
            throw new InvalidTokenException('Unable to create session token', 0, $e);
        }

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

        $this->session->set(key: static::SESSION_KEY, value: json_encode($token));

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
        $this->session->delete(key: static::SESSION_KEY);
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