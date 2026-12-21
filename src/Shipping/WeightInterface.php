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

namespace Tobento\Service\Cart\Shipping;

use JsonSerializable;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * A weight with its unit, e.g. 0.25 kg.
 */
interface WeightInterface extends JsonSerializable
{
    /**
     * Returns the value, e.g. 0.25.
     *
     * @return NumberInterface
     */
    public function value(): NumberInterface;

    /**
     * Returns the unit such as 'kg', 'g', 'lb' or 'oz'.
     *
     * @return string
     */
    public function unit(): string;

    /**
     * Returns the weight converted to the specified unit.
     *
     * @param string $unit Such as 'kg'.
     * @return static
     */
    public function to(string $unit): static;

    /**
     * Returns the sum with the specified weight, in this weight's unit.
     *
     * @param WeightInterface $weight
     * @return static
     */
    public function plus(WeightInterface $weight): static;

    /**
     * Returns the weight multiplied, e.g. by the quantity.
     *
     * @param NumberInterface|string|int $multiplier
     * @return static
     */
    public function multiply(NumberInterface|string|int $multiplier): static;

    /**
     * Returns -1, 0 or 1 if this weight is less than, equal to or greater than the specified weight.
     *
     * @param WeightInterface $weight
     * @return int
     */
    public function compare(WeightInterface $weight): int;

    /**
     * Returns true if the weight is zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool;

    /**
     * Returns the weight as array, e.g. to store it.
     *
     * @return array{value: string, unit: string} Such as ['value' => '0.25', 'unit' => 'kg'].
     */
    public function toArray(): array;
}