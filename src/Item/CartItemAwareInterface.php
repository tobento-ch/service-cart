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

namespace Tobento\Service\Cart\Item;

/**
 * For objects creating a cart item representing them, e.g. a product.
 */
interface CartItemAwareInterface
{
    /**
     * Returns a new cart item representing the object, e.g. new Item(id: '222', cart: 'product').
     *
     * @return ItemInterface
     */
    public function toCartItem(): ItemInterface;
}