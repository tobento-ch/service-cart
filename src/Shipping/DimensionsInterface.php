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
 * The dimensions of a piece with their unit, e.g. 20 × 15 × 10 cm.
 */
interface DimensionsInterface extends JsonSerializable
{
    /**
     * Returns the length.
     *
     * @return NumberInterface
     */
    public function length(): NumberInterface;

    /**
     * Returns the width.
     *
     * @return NumberInterface
     */
    public function width(): NumberInterface;

    /**
     * Returns the height.
     *
     * @return NumberInterface
     */
    public function height(): NumberInterface;

    /**
     * Returns the unit such as 'cm', 'mm', 'm' or 'in'.
     *
     * @return string
     */
    public function unit(): string;

    /**
     * Returns the dimensions converted to the specified unit.
     *
     * @param string $unit Such as 'cm'.
     * @return static
     */
    public function to(string $unit): static;

    /**
     * Returns the longest side.
     *
     * @return NumberInterface
     */
    public function longest(): NumberInterface;

    /**
     * Returns the girth: 2 × (the two shorter sides), e.g. for parcel size rules.
     *
     * @return NumberInterface
     */
    public function girth(): NumberInterface;

    /**
     * Returns the volume in the unit cubed.
     *
     * @return NumberInterface
     */
    public function volume(): NumberInterface;

    /**
     * Returns true if all sides are zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool;

    /**
     * Returns the dimensions as array, e.g. to store them.
     *
     * @return array{length: string, width: string, height: string, unit: string}
     */
    public function toArray(): array;
}