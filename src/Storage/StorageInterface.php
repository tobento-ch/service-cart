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

use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\CartStorageException;

/**
 * Stores carts by their id, e.g. in the session, a cookie or the database.
 *
 * Stores $cart->toArray() (or json_encode($cart)) and creates the cart again with the CartFactory.
 * Decides when a cart expires, e.g. a lifetime after $cart->updatedAt(), and throws CartExpiredException.
 */
interface StorageInterface
{
    /**
     * Returns the storage name.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns the cart with the specified id.
     *
     * @param string $id
     * @return CartInterface
     * @throws CartStorageException If the cart is not found, is expired or for any reason invalid.
     */
    public function fetchCart(string $id): CartInterface;

    /**
     * Returns a new, empty cart with a random id, created now. It is stored by updateCart().
     *
     * @return CartInterface
     */
    public function createCart(): CartInterface;

    /**
     * Stores the specified cart by its id and returns it, with the updated date set if its data changed.
     *
     * @param CartInterface $cart
     * @return CartInterface
     * @throws CartStorageException
     */
    public function updateCart(CartInterface $cart): CartInterface;

    /**
     * Deletes the specified cart.
     *
     * @param CartInterface $cart
     * @return void
     * @throws CartStorageException
     */
    public function deleteCart(CartInterface $cart): void;
}