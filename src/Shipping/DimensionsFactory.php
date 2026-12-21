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
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Creates dimensions, e.g. from the data stored with a product or an order.
 */
class DimensionsFactory implements DimensionsFactoryInterface
{
    /**
     * Create a new DimensionsFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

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
    ): DimensionsInterface {
        try {
            return new Dimensions(
                length: $length,
                width: $width,
                height: $height,
                unit: $unit,
                numberFactory: $this->numberFactory,
            );
        } catch (\InvalidArgumentException $e) {
            throw new DimensionsCreateException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Create new Dimensions from an array such as stored with a product or an order.
     *
     * @param array<array-key, mixed> $dimensions Such as ['length' => '20', 'width' => '15', 'height' => '10', 'unit' => 'cm'].
     * @return DimensionsInterface
     * @throws DimensionsCreateException
     */
    public function createDimensionsFromArray(array $dimensions): DimensionsInterface
    {
        try {
            $sides = [];

            foreach (['length', 'width', 'height'] as $name) {
                $value = $dimensions[$name] ?? null;

                if (!$value instanceof NumberInterface && !is_string($value) && !is_int($value)) {
                    throw new InvalidArgumentException(sprintf(
                        'Dimensions %s must be a numeric string or an integer',
                        $name,
                    ));
                }

                $sides[$name] = $value;
            }

            $unit = $dimensions['unit'] ?? 'cm';

            if (!is_string($unit)) {
                throw new InvalidArgumentException('Dimensions unit must be a string');
            }

            return $this->createDimensions(...$sides, unit: $unit);
        } catch (DimensionsCreateException $e) {
            // already wrapped by createDimensions(), not wrapped again:
            throw $e;
        } catch (\InvalidArgumentException $e) {
            throw new DimensionsCreateException($e->getMessage(), 0, $e);
        }
    }
}