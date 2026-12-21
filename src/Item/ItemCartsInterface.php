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
 * The item carts, by key such as 'product'.
 */
interface ItemCartsInterface
{
    /**
     * Adds an item cart by key.
     *
     * @param string $key Such as 'product'.
     * @param ItemCartInterface $itemCart
     * @return static $this
     */
    public function add(string $key, ItemCartInterface $itemCart): static;

    /**
     * Returns true if an item cart with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the item cart with the specified key, null if none.
     *
     * @param string $key
     * @return null|ItemCartInterface
     */
    public function get(string $key): null|ItemCartInterface;
}