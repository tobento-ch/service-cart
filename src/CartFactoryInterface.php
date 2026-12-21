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

namespace Tobento\Service\Cart;

use DateTimeImmutable;
use Tobento\Service\Cart\Exception\CartCreateException;

/**
 * Creates carts with their services, e.g. the item carts, the modifiers and the customer's price factory.
 */
interface CartFactoryInterface
{
    /**
     * Create a new cart without items.
     *
     * @param string $id A random string.
     * @param null|int|string $userId Null if none.
     * @param null|DateTimeImmutable $createdAt Null for now.
     * @param null|DateTimeImmutable $updatedAt Null for the created date.
     * @param array<array-key, mixed> $data Stored values, scalar, null or arrays of those.
     * @return CartInterface
     * @throws CartCreateException If the id is empty or the data not storable.
     */
    public function createCart(
        string $id,
        null|int|string $userId = null,
        null|DateTimeImmutable $createdAt = null,
        null|DateTimeImmutable $updatedAt = null,
        array $data = [],
    ): CartInterface;

    /**
     * Create a cart from stored data: each stored item is updated again by its item cart.
     * An item which cannot be updated anymore is dropped: in droppedItems() with the reasons,
     * so the cart is stored again without it.
     *
     * @param array<array-key, mixed> $data Such as ['id' => '...', 'user_id' => 5, 'created_at' => '...', 'updated_at' => '...', 'items' => [...], 'data' => [...]]
     * @return CartInterface
     * @throws CartCreateException If the id, the user id, a date or the data is invalid.
     */
    public function createCartFromArray(array $data): CartInterface;
}