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
use Tobento\Service\Cart\Exception\TokenCreateException;
use Tobento\Service\Cart\Exception\TokenDeleteException;
use Tobento\Service\Cart\Exception\TokenException;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Clock\SystemClock;
use Tobento\Service\Repository\RepositoryCreateException;
use Tobento\Service\Repository\RepositoryDeleteException;

/**
 * RepositoryTokenStorage: the token id is "itemId:secret", the repository stores the item id
 * and only the hash of the secret.
 */
class RepositoryTokenStorage implements TokenStorageInterface, CanDeleteExpiredTokens
{
    /**
     * Create a new RepositoryTokenStorage.
     *
     * @param CartTokenRepositoryInterface $repository
     * @param ClockInterface $clock
     * @param string $name
     */
    public function __construct(
        protected CartTokenRepositoryInterface $repository,
        protected ClockInterface $clock = new SystemClock(),
        protected string $name = 'repository',
    ) {}

    /**
     * Returns repository.
     *
     * @return CartTokenRepositoryInterface
     */
    public function repository(): CartTokenRepositoryInterface
    {
        return $this->repository;
    }

    /**
     * Returns a new instance with the specified clock.
     *
     * @param ClockInterface $clock
     * @return static
     */
    public function withClock(ClockInterface $clock): static
    {
        return new static($this->repository, $clock, $this->name);
    }

    /**
     * Returns token storage name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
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
        if (!str_contains($id, ':')) {
            throw new TokenNotFoundException('Invalid id');
        }

        [$itemId, $hash] = explode(':', $id, 2);

        $item = $this->repository()->findById($itemId);

        if (is_null($item)) {
            throw new TokenNotFoundException('Data not found');
        }

        try {
            $token = CartToken::fromArray($item->get('token'));
        } catch (Throwable $e) {
            throw new InvalidTokenException('Unable to create token', 0, $e);
        }

        if (!hash_equals($token->id(), hash('sha512', $hash))) {
            throw new InvalidTokenException(message: 'Invalid token id', token: $token);
        }

        $token = $token->withId($id);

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
     * @throws TokenCreateException
     */
    public function createToken(
        string $cartId,
        null|DateTimeInterface $issuedAt = null,
        null|DateTimeInterface $expiresAt = null,
    ): CartTokenInterface {
        $itemId = $this->createUniqueItemId(length: 64);
        $tokenId = $this->randomHash(128);

        $token = new CartToken(
            id: sprintf('%s:%s', $itemId, $tokenId),
            cartId: $cartId,
            issuedBy: static::class,
            issuedAt: $issuedAt ?: $this->clock->now(),
            expiresAt: $expiresAt,
        );

        $storageToken = $token->withId(hash('sha512', $tokenId));

        try {
            $this->repository()->create([
                'id' => $itemId,
                'cart_id' => $cartId,
                'token' => json_encode($storageToken),
                'expires_at' => $token->expiresAt(),
            ]);
        } catch (RepositoryCreateException $e) {
            throw new TokenCreateException($e->getMessage(), $e->getCode(), $e, $token);
        }

        return $token;
    }

    /**
     * Delete the specified token.
     *
     * @param CartTokenInterface $token
     * @return void
     * @throws TokenDeleteException
     */
    public function deleteToken(CartTokenInterface $token): void
    {
        if (!str_contains($token->id(), ':')) {
            return;
        }

        [$itemId] = explode(':', $token->id(), 2);

        try {
            $this->repository()->delete(where: ['id' => $itemId]);
        } catch (RepositoryDeleteException $e) {
            throw new TokenDeleteException($e->getMessage(), $e->getCode(), $e, $token);
        }
    }

    /**
     * Deletes all tokens of the specified cart, e.g. after the order or when the cart is deleted.
     *
     * @param string $cartId
     * @return void
     * @throws TokenDeleteException
     */
    public function deleteCartTokens(string $cartId): void
    {
        try {
            $this->repository()->delete(where: ['cart_id' => $cartId]);
        } catch (RepositoryDeleteException $e) {
            throw new TokenDeleteException($e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Deletes all expired tokens.
     *
     * @return bool
     *   True if the tokens were successfully deleted. False if there was an error.
     */
    public function deleteExpiredTokens(): bool
    {
        try {
            $this->repository()->delete(where: [
                'expires_at' => [
                    'not null',
                    '<' => $this->clock->now()->getTimestamp(),
                ],
            ]);
        } catch (RepositoryDeleteException $e) {
            return false;
        }

        return true;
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

    /**
     * Create a unique item id.
     *
     * @param positive-int $length
     * @return string
     */
    protected function createUniqueItemId(int $length): string
    {
        $id = $this->randomHash($length);

        $item = $this->repository()->findById($id);

        if (is_null($item)) {
            return $id;
        }

        return $this->createUniqueItemId($length);
    }
}