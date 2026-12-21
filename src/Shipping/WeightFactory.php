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

use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Exception\WeightCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Creates weights, e.g. from the data stored with a product or an order.
 */
class WeightFactory implements WeightFactoryInterface
{
    /**
     * Create a new WeightFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new Weight.
     *
     * @param NumberInterface|string|int|float $value Such as 0.25.
     * @param string $unit Such as 'kg', 'g', 'lb' or 'oz'.
     * @return WeightInterface
     * @throws WeightCreateException
     */
    public function createWeight(NumberInterface|string|int|float $value, string $unit = 'kg'): WeightInterface
    {
        try {
            return new Weight(value: $value, unit: $unit, numberFactory: $this->numberFactory);
        } catch (\InvalidArgumentException $e) {
            throw new WeightCreateException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Create a new Weight from an array such as stored with a product or an order.
     *
     * @param array<array-key, mixed> $weight Such as ['value' => '0.25', 'unit' => 'kg'].
     * @return WeightInterface
     * @throws WeightCreateException
     */
    public function createWeightFromArray(array $weight): WeightInterface
    {
        try {
            $value = $weight['value'] ?? null;
            $unit = $weight['unit'] ?? 'kg';

            if (!$value instanceof NumberInterface && !is_string($value) && !is_int($value)) {
                throw new InvalidArgumentException('Weight value must be a numeric string or an integer');
            }

            if (!is_string($unit)) {
                throw new InvalidArgumentException('Weight unit must be a string');
            }

            return $this->createWeight(value: $value, unit: $unit);
        } catch (WeightCreateException $e) {
            // already wrapped by createWeight(), not wrapped again:
            throw $e;
        } catch (\InvalidArgumentException $e) {
            throw new WeightCreateException($e->getMessage(), 0, $e);
        }
    }
}