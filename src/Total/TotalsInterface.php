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

use Countable;
use IteratorAggregate;
use Tobento\Service\Money\Price\LinePricesInterface;

/**
 * The totals of a cart, keyed by the total key, in the order added.
 *
 * @extends IteratorAggregate<string, TotalInterface>
 */
interface TotalsInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the specified total set by its key, replacing a total with the same key.
     *
     * @param TotalInterface $total
     * @return static
     */
    public function withTotal(TotalInterface $total): static;

    /**
     * Returns a new instance without the total with the specified key.
     *
     * @param string $key
     * @return static
     */
    public function without(string $key): static;

    /**
     * Returns true if a total with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the total with the specified key, null if none.
     *
     * @param string $key
     * @return null|TotalInterface
     */
    public function get(string $key): null|TotalInterface;

    /**
     * Returns all totals, keyed by the total key.
     *
     * @return array<string, TotalInterface>
     */
    public function all(): array;

    /**
     * Returns the price of each total, keyed by the total key, e.g. for the sum.
     *
     * @return LinePricesInterface
     */
    public function totals(): LinePricesInterface;

    /**
     * Returns the line prices of all totals for the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface;
}