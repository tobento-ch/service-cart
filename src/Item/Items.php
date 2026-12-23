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

use ArrayIterator;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Traversable;

/**
 * The resolved items of a cart, keyed by the item key.
 */
class Items implements ItemsInterface
{
    /**
     * @var array<string, ResolvedItemInterface>
     */
    protected array $items = [];

    /**
     * Create a new Items.
     *
     * @param ResolvedItemInterface ...$items
     */
    public function __construct(ResolvedItemInterface ...$items)
    {
        foreach ($items as $item) {
            $this->items[$item->key()] = $item;
        }
    }

    /**
     * Returns a new instance with the specified item set by its key, replacing an item with the same key.
     *
     * @param ResolvedItemInterface $item
     * @return static
     */
    public function withItem(ResolvedItemInterface $item): static
    {
        $new = clone $this;
        $new->items[$item->key()] = $item;
        return $new;
    }

    /**
     * Returns a new instance without the item with the specified key.
     *
     * @param string $key
     * @return static
     */
    public function without(string $key): static
    {
        $new = clone $this;
        unset($new->items[$key]);
        return $new;
    }

    /**
     * Returns true if an item with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    /**
     * Returns the item with the specified key, null if none.
     *
     * @param string $key
     * @return null|ResolvedItemInterface
     */
    public function get(string $key): null|ResolvedItemInterface
    {
        return $this->items[$key] ?? null;
    }

    /**
     * Returns all items, keyed by the item key.
     *
     * @return array<string, ResolvedItemInterface>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Returns a new instance with the latest added items only, the newest first.
     *
     * @param int $number The maximum number of items.
     * @return static
     */
    public function latest(int $number): static
    {
        $new = clone $this;
        $new->items = $number < 1 ? [] : array_slice(array_reverse($this->items, true), 0, $number, true);
        return $new;
    }

    /**
     * Returns true if there are items and all of them are orderable, otherwise false.
     *
     * @return bool
     */
    public function orderable(): bool
    {
        if ($this->count() === 0) {
            return false;
        }

        foreach ($this->all() as $item) {
            if (!$item->orderable()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the totals of the items, keyed by the item key, e.g. for the sum or the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function totals(): LinePricesInterface
    {
        $totals = [];

        foreach ($this->all() as $key => $item) {
            $totals[$key] = $item->total();
        }

        return new LinePrices(prices: $totals);
    }

    /**
     * Returns the stored data of all items.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        $data = [];

        foreach ($this->all() as $item) {
            $data[] = $item->toArray();
        }

        return $data;
    }

    /**
     * Returns the number of items.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Returns an iterator over the items.
     *
     * @return Traversable<string, ResolvedItemInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}