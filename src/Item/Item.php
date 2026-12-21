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

use Tobento\Service\Cart\Exception\InvalidArgumentException;

/**
 * An item as chosen by the customer: from the add form or a stored cart.
 */
class Item implements ItemInterface
{
    /**
     * Create a new Item.
     *
     * @param string $id The id of the purchasable such as the product id.
     * @param string $cart The key of the item cart such as 'product'.
     * @param int $quantity
     * @param ItemAttributesInterface $attributes The chosen options, the inputs of the customer and any data of the item cart.
     * @param null|string $key Null for the default key built from the id and the attributes.
     * @throws InvalidArgumentException If the id or the cart is empty, or the quantity lower than 1.
     */
    public function __construct(
        protected string $id,
        protected string $cart,
        protected int $quantity = 1,
        protected ItemAttributesInterface $attributes = new ItemAttributes(),
        protected null|string $key = null,
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Item id must not be empty');
        }

        if (trim($cart) === '') {
            throw new InvalidArgumentException('Item cart must not be empty');
        }

        if ($quantity < 1) {
            throw new InvalidArgumentException('Item quantity must be at least 1');
        }
    }

    /**
     * Returns the key, unique in the cart: the same product with the same choices has the same key.
     * Default: cart, id and a hash of the values of the storable attributes, e.g. 'default-222.a-1a2b3c4d'.
     *
     * @return string
     */
    public function key(): string
    {
        if ($this->key !== null) {
            return $this->key;
        }

        $key = $this->cart().'-'.$this->id();
        $attributes = [];

        foreach ($this->attributes()->filterStorable() as $attribute) {
            $attributes[$attribute->type()][$attribute->key()] = $attribute->value();
        }

        $attributes = $this->sortedKeys($attributes);

        if (!empty($attributes)) {
            $json = json_encode($attributes);
            $key .= '.a-'.substr(md5(is_string($json) ? $json : serialize($attributes)), 0, 8);
        }

        return $key;
    }

    /**
     * Returns a new instance with the specified key.
     *
     * @param string $key
     * @return static
     * @throws InvalidArgumentException If the key is empty.
     */
    public function withKey(string $key): static
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Item key must not be empty');
        }

        $new = clone $this;
        $new->key = $key;
        return $new;
    }

    /**
     * Returns the id of the purchasable such as the product id.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns the key of the item cart handling the item, e.g. 'product'.
     *
     * @return string
     */
    public function cart(): string
    {
        return $this->cart;
    }

    /**
     * Returns the quantity.
     *
     * @return int
     */
    public function quantity(): int
    {
        return $this->quantity;
    }

    /**
     * Returns a new instance with the specified quantity.
     *
     * @param int $quantity
     * @return static
     * @throws InvalidArgumentException If the quantity is lower than 1.
     */
    public function withQuantity(int $quantity): static
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Item quantity must be at least 1');
        }

        $new = clone $this;
        $new->quantity = $quantity;
        return $new;
    }

    /**
     * Returns the attributes: the chosen options, the inputs of the customer and any data of the item cart.
     *
     * @return ItemAttributesInterface
     */
    public function attributes(): ItemAttributesInterface
    {
        return $this->attributes;
    }

    /**
     * Returns a new instance with the specified attributes.
     *
     * @param ItemAttributesInterface $attributes
     * @return static
     */
    public function withAttributes(ItemAttributesInterface $attributes): static
    {
        $new = clone $this;
        $new->attributes = $attributes;
        return $new;
    }

    /**
     * Returns the stored data: what the customer chose and the key of its item cart.
     *
     * @return array{id: string, cart: string, quantity: int, attributes: list<array<string, mixed>>} The storable attributes only.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'cart' => $this->cart(),
            'quantity' => $this->quantity(),
            'attributes' => $this->attributes()->filterStorable()->toArray(),
        ];
    }

    /**
     * Returns the array sorted by its keys, recursively, so the order of adding does not change the key.
     *
     * @param array<array-key, mixed> $array
     * @return array<array-key, mixed>
     */
    protected function sortedKeys(array $array): array
    {
        ksort($array);

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->sortedKeys($value);
            }
        }

        return $array;
    }
}