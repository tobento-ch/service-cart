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

use DateTimeImmutable;
use DateTimeInterface;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Collection\StrictTypedData;

/**
 * The cart token.
 */
class CartToken implements CartTokenInterface
{
    /**
     * Create a new CartToken.
     *
     * @param string $id
     * @param string $cartId
     * @param string $issuedBy The class the token was issued by, e.g. the token storage class.
     * @param DateTimeInterface $issuedAt
     * @param null|DateTimeInterface $expiresAt
     */
    public function __construct(
        protected string $id,
        protected string $cartId,
        protected string $issuedBy,
        protected DateTimeInterface $issuedAt,
        protected null|DateTimeInterface $expiresAt = null,
    ) {}

    /**
     * Returns the token id.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns a new instance with the specified id.
     *
     * @param string $id
     * @return static
     */
    public function withId(string $id): static
    {
        $new = clone $this;
        $new->id = $id;
        return $new;
    }

    /**
     * Returns the id of the cart the token gives access to.
     *
     * @return string
     */
    public function cartId(): string
    {
        return $this->cartId;
    }

    /**
     * Returns the class the token was issued by, e.g. the token storage class.
     *
     * @return string
     */
    public function issuedBy(): string
    {
        return $this->issuedBy;
    }

    /**
     * Returns the point in time the token has been issued.
     *
     * @return DateTimeInterface
     */
    public function issuedAt(): DateTimeInterface
    {
        return $this->issuedAt;
    }

    /**
     * Returns the point in time after which the token MUST be considered expired.
     *
     * @return null|DateTimeInterface
     */
    public function expiresAt(): null|DateTimeInterface
    {
        return $this->expiresAt;
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     *
     * @return array
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id(),
            'cartId' => $this->cartId(),
            'issuedBy' => $this->issuedBy(),
            'issuedAt' => $this->issuedAt()->getTimestamp(),
            'expiresAt' => $this->expiresAt()?->getTimestamp(),
        ];
    }

    /**
     * Returns a new instance created from the specified array data, see jsonSerialize().
     *
     * @param array<array-key, mixed> $data
     * @return static
     * @throws InvalidArgumentException If the data is invalid.
     */
    public static function fromArray(array $data): static
    {
        $typed = new StrictTypedData($data);
        $issuedAt = $typed->get(key: 'issuedAt');
        $expiresAt = $typed->get(key: 'expiresAt');

        if (
            $typed->string(key: 'id') === ''
            || $typed->string(key: 'cartId') === ''
            || !is_int($issuedAt)
            || (!is_null($expiresAt) && !is_int($expiresAt))
        ) {
            throw new InvalidArgumentException('Invalid cart token data');
        }

        return new static(
            id: $typed->string(key: 'id'),
            cartId: $typed->string(key: 'cartId'),
            issuedBy: $typed->string(key: 'issuedBy'),
            issuedAt: new DateTimeImmutable()->setTimestamp($issuedAt),
            expiresAt: is_null($expiresAt) ? null : new DateTimeImmutable()->setTimestamp($expiresAt),
        );
    }

    /**
     * Returns a new instance created from the specified JSON string, see jsonSerialize().
     *
     * @param string $json
     * @return static
     * @throws InvalidArgumentException If the JSON or the data is invalid.
     */
    public static function fromJsonString(string $json): static
    {
        $data = json_decode($json, true);

        if (!is_array($data)) {
            throw new InvalidArgumentException('Invalid cart token JSON');
        }

        return static::fromArray($data);
    }
}