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
use Tobento\Service\Session\SessionInterface;

/**
 * Stores the carts in the session: a cart lives as long as the session, or shorter with a lifetime.
 * The session is started and saved by the app, e.g. by the session middleware.
 */
class SessionStorage implements StorageInterface
{
    /**
     * Create a new SessionStorage.
     *
     * @param SessionInterface $session
     * @param CartFactoryInterface $cartFactory
     * @param null|int $lifetime The seconds a cart is kept after its last update, null for as long as the session.
     * @param ClockInterface $clock
     * @param string $key The session key the carts are stored under.
     * @param string $name
     * @throws InvalidArgumentException If the lifetime is negative or the key empty.
     */
    public function __construct(
        protected SessionInterface $session,
        protected CartFactoryInterface $cartFactory,
        protected null|int $lifetime = null,
        protected ClockInterface $clock = new SystemClock(),
        protected string $key = '_carts',
        protected string $name = 'session',
    ) {
        if ($lifetime !== null && $lifetime < 0) {
            throw new InvalidArgumentException('Cart lifetime must not be negative');
        }

        if (trim($key) === '') {
            throw new InvalidArgumentException('Cart session key must not be empty');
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
     * @throws CartStorageException If the cart is not found, is expired or its stored data invalid. The expired cart is deleted.
     */
    public function fetchCart(string $id): CartInterface
    {
        $data = $this->stored()[$id] ?? null;

        if (!is_array($data)) {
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
     * Stores the specified cart by its id and returns it, with the updated date set if its data changed.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function updateCart(CartInterface $cart): CartInterface
    {
        $stored = $this->stored()[$cart->id()] ?? null;

        if (!is_array($stored) || $this->withoutDates($stored) !== $this->withoutDates($cart->toArray())) {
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
        $carts = $this->stored();
        unset($carts[$cart->id()]);
        $this->session->set($this->key, $carts);
    }

    /**
     * Returns the stored carts by id.
     *
     * @return array<array-key, mixed>
     */
    protected function stored(): array
    {
        $carts = $this->session->get($this->key, []);
        return is_array($carts) ? $carts : [];
    }

    /**
     * Stores the specified cart.
     *
     * @param CartInterface $cart
     * @return void
     */
    protected function store(CartInterface $cart): void
    {
        $carts = $this->stored();
        $carts[$cart->id()] = $cart->toArray();
        $this->session->set($this->key, $carts);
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