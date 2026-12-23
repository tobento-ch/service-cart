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

use Countable;
use IteratorAggregate;
use Tobento\Service\Money\Price\LinePricesInterface;

/**
 * The resolved items of a cart, keyed by the item key.
 *
 * @extends IteratorAggregate<string, ResolvedItemInterface>
 */
interface ItemsInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the specified item set by its key, replacing an item with the same key.
     *
     * @param ResolvedItemInterface $item
     * @return static
     */
    public function withItem(ResolvedItemInterface $item): static;

    /**
     * Returns a new instance without the item with the specified key.
     *
     * @param string $key
     * @return static
     */
    public function without(string $key): static;

    /**
     * Returns true if an item with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the item with the specified key, null if none.
     *
     * @param string $key
     * @return null|ResolvedItemInterface
     */
    public function get(string $key): null|ResolvedItemInterface;

    /**
     * Returns all items, keyed by the item key.
     *
     * @return array<string, ResolvedItemInterface>
     */
    public function all(): array;

    /**
     * Returns a new instance with the latest added items only, the newest first.
     *
     * @param int $number The maximum number of items.
     * @return static
     */
    public function latest(int $number): static;

    /**
     * Returns true if there are items and all of them are orderable, otherwise false.
     *
     * @return bool
     */
    public function orderable(): bool;

    /**
     * Returns the totals of the items, keyed by the item key, e.g. for the sum or the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function totals(): LinePricesInterface;

    /**
     * Returns the stored data of all items.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array;
}