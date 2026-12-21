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

use Tobento\Service\Cart\CartInterface;

/**
 * Resolves the items of one kind of purchasable (product, gift card, licence ...) for the cart.
 * It is added to the item carts by key, and the items keep that key, see ItemInterface::cart().
 *
 * add() gets the item as added and decides about an existing item with the same key, e.g. adding the quantity
 * to it. update() gets the item with its final quantity. Both return it resolved: checked, with title, price,
 * total, purchasable, orderable, updatable, removable and its messages (e.g. 'only 3 available'). The cart sets it.
 * If the item cannot be added or updated, they add the reason to $cart->messages() and return null.
 * remove() decides if the added item may be removed, with the reason in $cart->messages() if not.
 * Otherwise the cart is for reading only, e.g. the existing item.
 */
interface ItemCartInterface
{
    /**
     * Returns the resolved item added by the customer, e.g. with the quantity added to the existing item
     * with the same key, see $cart->addedItems(). The item is stored by the key of the resolved item.
     * Null if it cannot be added, with the reason in $cart->messages(), e.g. the product does not exist.
     *
     * @param CartInterface $cart
     * @param ItemInterface $item
     * @return null|ResolvedItemInterface
     */
    public function add(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface;

    /**
     * Returns the resolved item updated by the customer (e.g. the quantity) or loaded from storage.
     * Null if it cannot be updated, with the reason in $cart->messages(), e.g. a licence quantity.
     *
     * @param CartInterface $cart
     * @param ItemInterface $item
     * @return null|ResolvedItemInterface
     */
    public function update(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface;

    /**
     * Returns true if the added item may be removed by the customer, otherwise false,
     * with the reason in $cart->messages(), e.g. an item not removable.
     *
     * @param CartInterface $cart
     * @param ResolvedItemInterface $item The added item.
     * @return bool
     */
    public function remove(CartInterface $cart, ResolvedItemInterface $item): bool;
}