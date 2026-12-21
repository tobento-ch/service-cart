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
 * The dimensions of a piece with their unit, e.g. 20 × 15 × 10 cm.
 */
class Dimensions implements DimensionsInterface
{
    /**
     * The units in millimetres.
     */
    public const array UNITS = [
        'mm' => '1',
        'cm' => '10',
        'm' => '1000',
        'in' => '25.4',
        'ft' => '304.8',
    ];

    /**
     * @var NumberInterface
     */
    protected NumberInterface $length;

    /**
     * @var NumberInterface
     */
    protected NumberInterface $width;

    /**
     * @var NumberInterface
     */
    protected NumberInterface $height;

    /**
     * Create a new Dimensions.
     *
     * @param NumberInterface|string|int|float $length
     * @param NumberInterface|string|int|float $width
     * @param NumberInterface|string|int|float $height
     * @param string $unit Such as 'cm', 'mm', 'm' or 'in'.
     * @param NumberFactoryInterface $numberFactory
     * @throws InvalidArgumentException If a value is negative or the unit unknown.
     */
    public function __construct(
        NumberInterface|string|int|float $length,
        NumberInterface|string|int|float $width,
        NumberInterface|string|int|float $height,
        protected string $unit = 'cm',
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {
        if (!array_key_exists($unit, static::UNITS)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown dimensions unit [%s], units are: %s',
                $unit,
                implode(', ', array_keys(static::UNITS)),
            ));
        }

        $this->length = $this->ensureNotNegative($length, 'length');
        $this->width = $this->ensureNotNegative($width, 'width');
        $this->height = $this->ensureNotNegative($height, 'height');
    }

    /**
     * Returns the length.
     *
     * @return NumberInterface
     */
    public function length(): NumberInterface
    {
        return $this->length;
    }

    /**
     * Returns the width.
     *
     * @return NumberInterface
     */
    public function width(): NumberInterface
    {
        return $this->width;
    }

    /**
     * Returns the height.
     *
     * @return NumberInterface
     */
    public function height(): NumberInterface
    {
        return $this->height;
    }

    /**
     * Returns the unit such as 'cm', 'mm', 'm' or 'in'.
     *
     * @return string
     */
    public function unit(): string
    {
        return $this->unit;
    }

    /**
     * Returns the dimensions converted to the specified unit.
     *
     * @param string $unit Such as 'cm'.
     * @return static
     * @throws InvalidArgumentException If the unit is unknown.
     */
    public function to(string $unit): static
    {
        if (!array_key_exists($unit, static::UNITS)) {
            throw new InvalidArgumentException(sprintf('Unknown dimensions unit [%s]', $unit));
        }

        if ($unit === $this->unit()) {
            return $this;
        }

        $from = static::UNITS[$this->unit()];
        $to = static::UNITS[$unit];

        $new = clone $this;
        $new->length = $this->length()->multiply($from)->divide($to, 10);
        $new->width = $this->width()->multiply($from)->divide($to, 10);
        $new->height = $this->height()->multiply($from)->divide($to, 10);
        $new->unit = $unit;
        return $new;
    }

    /**
     * Returns the longest side.
     *
     * @return NumberInterface
     */
    public function longest(): NumberInterface
    {
        return $this->sorted()[2];
    }

    /**
     * Returns the girth: 2 × (the two shorter sides), e.g. for parcel size rules.
     *
     * @return NumberInterface
     */
    public function girth(): NumberInterface
    {
        $sides = $this->sorted();

        return $sides[0]->plus($sides[1])->multiply(2);
    }

    /**
     * Returns the volume in the unit cubed.
     *
     * @return NumberInterface
     */
    public function volume(): NumberInterface
    {
        return $this->length()->multiply($this->width())->multiply($this->height());
    }

    /**
     * Returns true if all sides are zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool
    {
        return $this->length()->isZero() && $this->width()->isZero() && $this->height()->isZero();
    }

    /**
     * Returns the dimensions as array, e.g. to store them.
     *
     * @return array{length: string, width: string, height: string, unit: string}
     */
    public function toArray(): array
    {
        return [
            'length' => $this->length()->value(),
            'width' => $this->width()->value(),
            'height' => $this->height()->value(),
            'unit' => $this->unit(),
        ];
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     *
     * @return array{length: string, width: string, height: string, unit: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the sides sorted from the shortest to the longest.
     *
     * @return array{0: NumberInterface, 1: NumberInterface, 2: NumberInterface}
     */
    protected function sorted(): array
    {
        $sides = [$this->length(), $this->width(), $this->height()];
        usort($sides, fn (NumberInterface $a, NumberInterface $b): int => $a->compare($b));
        return [$sides[0], $sides[1], $sides[2]];
    }

    /**
     * Returns the number, ensured not to be negative.
     *
     * @param NumberInterface|string|int|float $number
     * @param string $name For the exception message.
     * @return NumberInterface
     * @throws InvalidArgumentException If the number is negative.
     */
    protected function ensureNotNegative(NumberInterface|string|int|float $number, string $name): NumberInterface
    {
        $number = $this->numberFactory->createNumber($number);

        if ($number->isNegative()) {
            throw new InvalidArgumentException(sprintf('Dimensions %s must not be negative', $name));
        }

        return $number;
    }
}