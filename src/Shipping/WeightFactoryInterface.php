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

use Tobento\Service\Cart\Exception\WeightCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * WeightFactoryInterface
 */
interface WeightFactoryInterface
{
    /**
     * Create a new Weight.
     *
     * @param NumberInterface|string|int|float $value Such as 0.25.
     * @param string $unit Such as 'kg', 'g', 'lb' or 'oz'.
     * @return WeightInterface
     * @throws WeightCreateException
     */
    public function createWeight(NumberInterface|string|int|float $value, string $unit = 'kg'): WeightInterface;

    /**
     * Create a new Weight from an array such as stored with a product or an order.
     *
     * @param array<array-key, mixed> $weight Such as ['value' => '0.25', 'unit' => 'kg'].
     * @return WeightInterface
     * @throws WeightCreateException
     */
    public function createWeightFromArray(array $weight): WeightInterface;
}