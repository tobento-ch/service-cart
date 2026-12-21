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
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * A weight with its unit, e.g. 0.25 kg.
 */
class Weight implements WeightInterface
{
    /**
     * The units in grams.
     */
    public const array UNITS = [
        'mg' => '0.001',
        'g' => '1',
        'kg' => '1000',
        't' => '1000000',
        'oz' => '28.349523125',
        'lb' => '453.59237',
    ];

    /**
     * @var NumberInterface
     */
    protected NumberInterface $value;

    /**
     * Create a new Weight.
     *
     * @param NumberInterface|string|int|float $value Such as 0.25.
     * @param string $unit Such as 'kg', 'g', 'lb' or 'oz'.
     * @param NumberFactoryInterface $numberFactory
     * @throws InvalidArgumentException If the value is negative or the unit unknown.
     */
    public function __construct(
        NumberInterface|string|int|float $value,
        protected string $unit = 'kg',
        NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {
        if (!array_key_exists($unit, static::UNITS)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown weight unit [%s], units are: %s',
                $unit,
                implode(', ', array_keys(static::UNITS)),
            ));
        }

        $this->value = $numberFactory->createNumber($value);

        if ($this->value->isNegative()) {
            throw new InvalidArgumentException('Weight must not be negative');
        }
    }

    /**
     * Returns the value, e.g. 0.25.
     *
     * @return NumberInterface
     */
    public function value(): NumberInterface
    {
        return $this->value;
    }

    /**
     * Returns the unit such as 'kg', 'g', 'lb' or 'oz'.
     *
     * @return string
     */
    public function unit(): string
    {
        return $this->unit;
    }

    /**
     * Returns the weight converted to the specified unit.
     *
     * @param string $unit Such as 'kg'.
     * @return static
     * @throws InvalidArgumentException If the unit is unknown.
     */
    public function to(string $unit): static
    {
        if (!array_key_exists($unit, static::UNITS)) {
            throw new InvalidArgumentException(sprintf('Unknown weight unit [%s]', $unit));
        }

        if ($unit === $this->unit()) {
            return $this;
        }

        $grams = $this->value()->multiply(static::UNITS[$this->unit()]);

        $new = clone $this;
        $new->value = $grams->divide(static::UNITS[$unit], 10);
        $new->unit = $unit;
        return $new;
    }

    /**
     * Returns the sum with the specified weight, in this weight's unit.
     *
     * @param WeightInterface $weight
     * @return static
     */
    public function plus(WeightInterface $weight): static
    {
        $other = $weight->unit() === $this->unit()
            ? $weight->value()
            : $weight->to($this->unit())->value();

        $new = clone $this;
        $new->value = $this->value()->plus($other);
        return $new;
    }

    /**
     * Returns the weight multiplied, e.g. by the quantity.
     *
     * @param NumberInterface|string|int $multiplier
     * @return static
     * @throws InvalidArgumentException If the result is negative.
     */
    public function multiply(NumberInterface|string|int $multiplier): static
    {
        $new = clone $this;
        $new->value = $this->value()->multiply($multiplier);

        if ($new->value->isNegative()) {
            throw new InvalidArgumentException('Weight must not be negative');
        }

        return $new;
    }

    /**
     * Returns -1, 0 or 1 if this weight is less than, equal to or greater than the specified weight.
     *
     * @param WeightInterface $weight
     * @return int
     */
    public function compare(WeightInterface $weight): int
    {
        return $this->to('g')->value()->compare($weight->to('g')->value());
    }

    /**
     * Returns true if the weight is zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool
    {
        return $this->value()->isZero();
    }

    /**
     * Returns the weight as array, e.g. to store it.
     *
     * @return array{value: string, unit: string} Such as ['value' => '0.25', 'unit' => 'kg'].
     */
    public function toArray(): array
    {
        return [
            'value' => $this->value()->value(),
            'unit' => $this->unit(),
        ];
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     *
     * @return array{value: string, unit: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}