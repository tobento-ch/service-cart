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
 * The item carts, by key such as 'product'.
 */
class ItemCarts implements ItemCartsInterface
{
    /**
     * @var array<string, ItemCartInterface>
     */
    protected array $itemCarts = [];

    /**
     * Adds an item cart by key.
     *
     * @param string $key Such as 'product'.
     * @param ItemCartInterface $itemCart
     * @return static $this
     * @throws InvalidArgumentException If the key is empty.
     */
    public function add(string $key, ItemCartInterface $itemCart): static
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Item cart key must not be empty');
        }

        $this->itemCarts[$key] = $itemCart;
        return $this;
    }

    /**
     * Returns true if an item cart with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->itemCarts);
    }

    /**
     * Returns the item cart with the specified key, null if none.
     *
     * @param string $key
     * @return null|ItemCartInterface
     */
    public function get(string $key): null|ItemCartInterface
    {
        return $this->itemCarts[$key] ?? null;
    }
}