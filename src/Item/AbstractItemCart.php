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
 * Resolves added and updated items the same way, with resolve().
 *
 * Override add(), update() or remove() for items behaving differently, e.g. a licence which cannot be added twice,
 * or merge() for an item added again, e.g. replacing the existing item instead of adding the quantity.
 */
abstract class AbstractItemCart implements ItemCartInterface
{
    /**
     * Returns the resolved item added by the customer, merged with the existing item with the same key, see merge().
     * Null if it cannot be added, with the reason in $cart->messages(), e.g. an existing item not updatable.
     *
     * @param CartInterface $cart
     * @param ItemInterface $item
     * @return null|ResolvedItemInterface
     */
    public function add(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        $existing = $cart->addedItems()->get($item->key());

        if ($existing !== null && !$existing->updatable()) {
            $cart->messages()->add(
                level: 'notice',
                message: ':title is already in your cart.',
                parameters: [':title' => $existing->title()],
            );
            return null;
        }

        return $this->resolve($cart, $this->merge(item: $item, existing: $existing));
    }

    /**
     * Returns the item to resolve, added again if an existing item has the same key: by default with the
     * quantity added to the existing one. Override it e.g. to replace the existing item, to keep a maximum,
     * or to add a new item each time by a storable attribute making its key unique.
     *
     * @param ItemInterface $item The item as added, with the quantity added only.
     * @param null|ResolvedItemInterface $existing The existing item with the same key, null if none.
     * @return ItemInterface
     */
    protected function merge(ItemInterface $item, null|ResolvedItemInterface $existing): ItemInterface
    {
        if ($existing === null) {
            return $item;
        }

        return $item->withQuantity($item->quantity() + $existing->quantity());
    }

    /**
     * Returns the resolved item updated by the customer (e.g. the quantity) or loaded from storage.
     * Null if it cannot be updated, with the reason in $cart->messages().
     *
     * @param CartInterface $cart
     * @param ItemInterface $item
     * @return null|ResolvedItemInterface
     */
    public function update(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        $existing = $cart->addedItems()->get($item->key());

        if (
            $existing !== null
            && !$existing->updatable()
            && $existing->quantity() !== $item->quantity()
        ) {
            $cart->messages()->add(
                level: 'notice',
                message: 'The quantity of :title cannot be changed.',
                parameters: [':title' => $existing->title()],
            );
            return null;
        }

        return $this->resolve($cart, $item);
    }

    /**
     * Returns true if the added item may be removed by the customer, otherwise false,
     * with the reason in $cart->messages(), e.g. an item not removable.
     *
     * @param CartInterface $cart
     * @param ResolvedItemInterface $item The added item.
     * @return bool
     */
    public function remove(CartInterface $cart, ResolvedItemInterface $item): bool
    {
        if (!$item->removable()) {
            $cart->messages()->add(
                level: 'notice',
                message: ':title cannot be removed from your cart.',
                parameters: [':title' => $item->title()],
            );
            return false;
        }

        return true;
    }

    /**
     * Returns the resolved item: checked, with title, price, total, purchasable, orderable, updatable, removable and its messages.
     * Null if it cannot be resolved, with the reason in $cart->messages(), e.g. the product does not exist.
     *
     * @param CartInterface $cart For reading and messages only.
     * @param ItemInterface $item The item with its final quantity.
     * @return null|ResolvedItemInterface E.g. ResolvedItem::fromItem($item, title: ..., price: ..., total: ...)
     */
    abstract protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface;
}