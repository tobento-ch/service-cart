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

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\CartStorageException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Clock\SystemClock;

/**
 * Stores the carts in memory, e.g. for tests or a "buy now" cart used within one request.
 */
class InMemoryStorage implements StorageInterface
{
    /**
     * @var array<string, array<array-key, mixed>> The stored carts by id, see CartInterface::toArray().
     */
    protected array $carts = [];

    /**
     * Create a new InMemoryStorage.
     *
     * @param CartFactoryInterface $cartFactory
     * @param null|int $lifetime The seconds a cart is kept after its last update, null for no expiry.
     * @param ClockInterface $clock
     * @param string $name
     * @throws InvalidArgumentException If the lifetime is negative.
     */
    public function __construct(
        protected CartFactoryInterface $cartFactory,
        protected null|int $lifetime = null,
        protected ClockInterface $clock = new SystemClock(),
        protected string $name = 'inmemory',
    ) {
        if ($lifetime !== null && $lifetime < 0) {
            throw new InvalidArgumentException('Cart lifetime must not be negative');
        }
    }

    /**
     * Returns a new instance with the specified clock and the same stored data, e.g. to move the time in tests.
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
     * @throws CartStorageException If the cart is not found, or is expired: the expired cart is deleted.
     */
    public function fetchCart(string $id): CartInterface
    {
        if (!array_key_exists($id, $this->carts)) {
            throw new CartNotFoundException($id);
        }

        $cart = $this->cartFactory->createCartFromArray($this->carts[$id]);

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
        return $this->cartFactory->createCart(id: $this->randomHash(32), createdAt: $this->now());
    }

    /**
     * Stores the specified cart by its id and returns it, with the updated date set if its data changed.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function updateCart(CartInterface $cart): CartInterface
    {
        $stored = $this->carts[$cart->id()] ?? null;

        if ($stored === null || $this->withoutDates($stored) !== $this->withoutDates($cart->toArray())) {
            $cart = $cart->withUpdatedAt($this->now());
        }

        $this->carts[$cart->id()] = $cart->toArray();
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
        unset($this->carts[$cart->id()]);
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

        return $cart->updatedAt()->modify(sprintf('+%d seconds', $this->lifetime)) < $this->now();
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
     * Returns the current point in time.
     *
     * @return DateTimeImmutable
     */
    protected function now(): DateTimeImmutable
    {
        return $this->clock->now();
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