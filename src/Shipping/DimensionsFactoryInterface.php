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

use Tobento\Service\Cart\Exception\DimensionsCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * DimensionsFactoryInterface
 */
interface DimensionsFactoryInterface
{
    /**
     * Create new Dimensions.
     *
     * @param NumberInterface|string|int|float $length
     * @param NumberInterface|string|int|float $width
     * @param NumberInterface|string|int|float $height
     * @param string $unit Such as 'cm', 'mm', 'm' or 'in'.
     * @return DimensionsInterface
     * @throws DimensionsCreateException
     */
    public function createDimensions(
        NumberInterface|string|int|float $length,
        NumberInterface|string|int|float $width,
        NumberInterface|string|int|float $height,
        string $unit = 'cm',
    ): DimensionsInterface;

    /**
     * Create new Dimensions from an array such as stored with a product or an order.
     *
     * @param array<array-key, mixed> $dimensions Such as ['length' => '20', 'width' => '15', 'height' => '10', 'unit' => 'cm'].
     * @return DimensionsInterface
     * @throws DimensionsCreateException
     */
    public function createDimensionsFromArray(array $dimensions): DimensionsInterface;
}