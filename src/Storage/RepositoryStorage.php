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
use Tobento\Service\Repository\RepositoryException;

/**
 * Stores the carts in a repository, e.g. the database.
 */
class RepositoryStorage implements StorageInterface, CanDeleteExpiredCarts
{
    /**
     * Create a new RepositoryStorage.
     *
     * @param CartRepositoryInterface $repository
     * @param CartFactoryInterface $cartFactory
     * @param null|int $lifetime The seconds a cart is kept after its last update, null for no expiry.
     * @param ClockInterface $clock
     * @param string $name
     * @throws InvalidArgumentException If the lifetime is negative.
     */
    public function __construct(
        protected CartRepositoryInterface $repository,
        protected CartFactoryInterface $cartFactory,
        protected null|int $lifetime = null,
        protected ClockInterface $clock = new SystemClock(),
        protected string $name = 'repository',
    ) {
        if ($lifetime !== null && $lifetime < 0) {
            throw new InvalidArgumentException('Cart lifetime must not be negative');
        }
    }

    /**
     * Returns repository.
     *
     * @return CartRepositoryInterface
     */
    public function repository(): CartRepositoryInterface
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
     * @throws CartStorageException If the cart is not found, is expired or its stored data invalid. The expired cart is deleted.
     */
    public function fetchCart(string $id): CartInterface
    {
        $item = $this->repository()->findById($id);

        if (is_null($item)) {
            throw new CartNotFoundException($id);
        }

        try {
            $cart = $this->cartFactory->createCartFromArray($item->get('cart'));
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
        return $this->cartFactory->createCart(id: $this->createUniqueItemId(length: 32), createdAt: $this->clock->now());
    }

    /**
     * Stores the specified cart by its id and returns it, with the updated date set if its data changed.
     *
     * @param CartInterface $cart
     * @return CartInterface
     * @throws CartStorageException
     */
    public function updateCart(CartInterface $cart): CartInterface
    {
        try {
            $item = $this->repository()->findById($cart->id());
            $stored = $item?->get('cart');

            if (!is_array($stored) || $this->withoutDates($stored) !== $this->withoutDates($cart->toArray())) {
                $cart = $cart->withUpdatedAt($this->clock->now());
            }

            $attributes = [
                'user_id' => $cart->userId(),
                'cart' => json_encode($cart),
                'updated_at' => $cart->updatedAt(),
            ];

            if (is_null($item)) {
                $this->repository()->create(['id' => $cart->id(), ...$attributes]);
            } else {
                $this->repository()->updateById($cart->id(), $attributes);
            }
        } catch (RepositoryException $e) {
            throw new CartStorageException($e->getMessage(), 0, $e);
        }

        return $cart;
    }

    /**
     * Deletes the specified cart.
     *
     * @param CartInterface $cart
     * @return void
     * @throws CartStorageException
     */
    public function deleteCart(CartInterface $cart): void
    {
        try {
            $this->repository()->delete(where: ['id' => $cart->id()]);
        } catch (RepositoryException $e) {
            throw new CartStorageException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Deletes all expired carts, none if there is no lifetime.
     *
     * @return bool
     *   True if the carts were successfully deleted. False if there was an error.
     */
    public function deleteExpiredCarts(): bool
    {
        if ($this->lifetime === null) {
            return true;
        }

        try {
            $this->repository()->delete(where: [
                'updated_at' => ['<' => $this->clock->now()->getTimestamp() - $this->lifetime],
            ]);
        } catch (RepositoryException $e) {
            return false;
        }

        return true;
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