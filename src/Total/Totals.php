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

namespace Tobento\Service\Cart\Total;

use ArrayIterator;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Traversable;

/**
 * The totals of a cart, keyed by the total key, in the order added.
 */
class Totals implements TotalsInterface
{
    /**
     * @var array<string, TotalInterface>
     */
    protected array $totals = [];

    /**
     * Create a new Totals.
     *
     * @param TotalInterface ...$totals
     */
    public function __construct(TotalInterface ...$totals)
    {
        foreach ($totals as $total) {
            $this->totals[$total->key()] = $total;
        }
    }

    /**
     * Returns a new instance with the specified total set by its key, replacing a total with the same key.
     *
     * @param TotalInterface $total
     * @return static
     */
    public function withTotal(TotalInterface $total): static
    {
        $new = clone $this;
        $new->totals[$total->key()] = $total;
        return $new;
    }

    /**
     * Returns a new instance without the total with the specified key.
     *
     * @param string $key
     * @return static
     */
    public function without(string $key): static
    {
        $new = clone $this;
        unset($new->totals[$key]);
        return $new;
    }

    /**
     * Returns true if a total with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->totals);
    }

    /**
     * Returns the total with the specified key, null if none.
     *
     * @param string $key
     * @return null|TotalInterface
     */
    public function get(string $key): null|TotalInterface
    {
        return $this->totals[$key] ?? null;
    }

    /**
     * Returns all totals, keyed by the total key.
     *
     * @return array<string, TotalInterface>
     */
    public function all(): array
    {
        return $this->totals;
    }

    /**
     * Returns the price of each total, keyed by the total key, e.g. for the sum.
     *
     * @return LinePricesInterface
     */
    public function totals(): LinePricesInterface
    {
        $prices = [];

        foreach ($this->all() as $key => $total) {
            $prices[$key] = $total->price();
        }

        return new LinePrices(prices: $prices);
    }

    /**
     * Returns the line prices of all totals for the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface
    {
        $linePrices = new LinePrices();

        foreach ($this->all() as $total) {
            $linePrices = $linePrices->withAdded($total->linePrices());
        }

        return $linePrices;
    }

    /**
     * Returns the number of totals.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->totals);
    }

    /**
     * Returns an iterator over the totals.
     *
     * @return Traversable<string, TotalInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->totals);
    }
}