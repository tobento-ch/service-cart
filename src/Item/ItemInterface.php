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
 * An item as chosen by the customer: from the add form or a stored cart.
 *
 * Only what the customer chose (id, quantity, attributes), the item cart resolves it
 * into a ResolvedItemInterface (title, price, total ...). Only this is stored, see toArray().
 */
interface ItemInterface
{
    /**
     * Returns the key, unique in the cart: the same product with the same choices has the same key.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns a new instance with the specified key.
     *
     * @param string $key
     * @return static
     */
    public function withKey(string $key): static;

    /**
     * Returns the id of the purchasable such as the product id.
     *
     * @return string
     */
    public function id(): string;

    /**
     * Returns the key of the item cart handling the item, e.g. 'product'.
     *
     * @return string
     */
    public function cart(): string;

    /**
     * Returns the quantity.
     *
     * @return int
     */
    public function quantity(): int;

    /**
     * Returns a new instance with the specified quantity.
     *
     * @param int $quantity
     * @return static
     */
    public function withQuantity(int $quantity): static;

    /**
     * Returns the attributes: the chosen options, the inputs of the customer and any data of the item cart.
     * Their type, key and value are stored and part of the default key, e.g. the shown ones:
     * $item->attributes()->filterPublic()->sortByPriority().
     *
     * @return ItemAttributesInterface
     */
    public function attributes(): ItemAttributesInterface;

    /**
     * Returns a new instance with the specified attributes.
     *
     * @param ItemAttributesInterface $attributes
     * @return static
     */
    public function withAttributes(ItemAttributesInterface $attributes): static;

    /**
     * Returns the stored data: what the customer chose and the key of its item cart.
     *
     * @return array{id: string, cart: string, quantity: int, attributes: list<array<string, mixed>>} The storable attributes only.
     */
    public function toArray(): array;
}