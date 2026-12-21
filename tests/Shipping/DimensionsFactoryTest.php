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

namespace Tobento\Service\Cart\Test\Shipping;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Exception\DimensionsCreateException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Shipping\Dimensions;
use Tobento\Service\Cart\Shipping\DimensionsFactory;
use Tobento\Service\Cart\Shipping\DimensionsFactoryInterface;
use Tobento\Service\Cart\Shipping\DimensionsInterface;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;

class DimensionsFactoryTest extends TestCase
{
    public function testThatImplementsDimensionsFactoryInterface()
    {
        $this->assertInstanceOf(DimensionsFactoryInterface::class, new DimensionsFactory());
    }

    public function testConstructorWithNumberFactory()
    {
        $dimensions = new DimensionsFactory(numberFactory: new NumberFactory())->createDimensions(length: 20, width: 15, height: 10);

        $this->assertSame('20', $dimensions->length()->value());
    }

    public function testCreateDimensionsMethod()
    {
        $dimensions = new DimensionsFactory()->createDimensions(length: 20, width: '15.5', height: 10.5, unit: 'mm');

        $this->assertInstanceOf(Dimensions::class, $dimensions);
        $this->assertSame(['length' => '20', 'width' => '15.5', 'height' => '10.5', 'unit' => 'mm'], $dimensions->toArray());
    }

    public function testCreateDimensionsMethodWithDefaultUnit()
    {
        $this->assertSame('cm', new DimensionsFactory()->createDimensions(length: 20, width: 15, height: 10)->unit());
    }

    public function testCreateDimensionsMethodWithNumber()
    {
        $dimensions = new DimensionsFactory()->createDimensions(length: new Number('20'), width: 15, height: 10);

        $this->assertSame('20', $dimensions->length()->value());
    }

    public function testCreateDimensionsMethodThrowsDimensionsCreateExceptionIfUnitIsUnknown()
    {
        try {
            new DimensionsFactory()->createDimensions(length: 20, width: 15, height: 10, unit: 'km');
            $this->fail('No exception thrown');
        } catch (DimensionsCreateException $e) {
            $this->assertSame('Unknown dimensions unit [km], units are: mm, cm, m, in, ft', $e->getMessage());
            // the cause:
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function testCreateDimensionsMethodThrowsDimensionsCreateExceptionIfValueIsNegative()
    {
        $this->expectException(DimensionsCreateException::class);
        $this->expectExceptionMessage('Dimensions height must not be negative');

        new DimensionsFactory()->createDimensions(length: 20, width: 15, height: -1);
    }

    public function testCreateDimensionsMethodThrowsDimensionsCreateExceptionIfValueIsInvalid()
    {
        try {
            new DimensionsFactory()->createDimensions(length: 'twenty', width: 15, height: 10);
            $this->fail('No exception thrown');
        } catch (DimensionsCreateException $e) {
            // the exception of the money service as the cause:
            $this->assertInstanceOf(NumberCreateException::class, $e->getPrevious());
        }
    }

    public function testCreateDimensionsFromArrayMethod()
    {
        $dimensions = new DimensionsFactory()->createDimensionsFromArray(dimensions: [
            'length' => '20',
            'width' => '15.5',
            'height' => 10,
            'unit' => 'mm',
        ]);

        $this->assertInstanceOf(DimensionsInterface::class, $dimensions);
        $this->assertSame(['length' => '20', 'width' => '15.5', 'height' => '10', 'unit' => 'mm'], $dimensions->toArray());
    }

    public function testCreateDimensionsFromArrayMethodWithDefaultUnit()
    {
        $dimensions = new DimensionsFactory()->createDimensionsFromArray(dimensions: ['length' => '20', 'width' => '15', 'height' => '10']);

        $this->assertSame('cm', $dimensions->unit());
    }

    public function testCreateDimensionsFromArrayMethodWithToArray()
    {
        // as stored:
        $dimensions = new Dimensions(length: 20, width: '15.5', height: 10, unit: 'in');

        $this->assertSame(
            $dimensions->toArray(),
            new DimensionsFactory()->createDimensionsFromArray(dimensions: $dimensions->toArray())->toArray(),
        );
    }

    public function testCreateDimensionsFromArrayMethodWithNumbers()
    {
        $dimensions = new DimensionsFactory()->createDimensionsFromArray(dimensions: [
            'length' => new Number('20'),
            'width' => new Number('15'),
            'height' => new Number('10'),
        ]);

        $this->assertSame('20', $dimensions->length()->value());
    }

    public function testCreateDimensionsFromArrayMethodThrowsDimensionsCreateExceptionIfValueIsMissingOrInvalidType()
    {
        $invalid = [
            'length' => ['width' => '15', 'height' => '10'],
            'width' => ['length' => '20', 'width' => null, 'height' => '10'],
            // a float, as stored values are strings:
            'height' => ['length' => '20', 'width' => '15', 'height' => 10.5],
        ];

        foreach ($invalid as $name => $dimensions) {
            try {
                new DimensionsFactory()->createDimensionsFromArray(dimensions: $dimensions);
                $this->fail('No exception thrown for '.$name);
            } catch (DimensionsCreateException $e) {
                $this->assertSame(sprintf('Dimensions %s must be a numeric string or an integer', $name), $e->getMessage());
            }
        }
    }

    public function testCreateDimensionsFromArrayMethodThrowsDimensionsCreateExceptionIfValueIsNotNumeric()
    {
        foreach (['twenty', '', '1e2'] as $value) {
            try {
                new DimensionsFactory()->createDimensionsFromArray(dimensions: ['length' => $value, 'width' => '15', 'height' => '10']);
                $this->fail('No exception thrown for '.$value);
            } catch (DimensionsCreateException $e) {
                $this->assertInstanceOf(NumberCreateException::class, $e->getPrevious());
            }
        }
    }

    public function testCreateDimensionsFromArrayMethodThrowsDimensionsCreateExceptionIfUnitIsNotString()
    {
        $this->expectException(DimensionsCreateException::class);
        $this->expectExceptionMessage('Dimensions unit must be a string');

        new DimensionsFactory()->createDimensionsFromArray(dimensions: ['length' => '20', 'width' => '15', 'height' => '10', 'unit' => 10]);
    }

    public function testCreateDimensionsFromArrayMethodThrowsDimensionsCreateExceptionIfUnitIsUnknown()
    {
        $this->expectException(DimensionsCreateException::class);
        $this->expectExceptionMessage('Unknown dimensions unit [inch], units are: mm, cm, m, in, ft');

        new DimensionsFactory()->createDimensionsFromArray(dimensions: ['length' => '20', 'width' => '15', 'height' => '10', 'unit' => 'inch']);
    }

    public function testCreateDimensionsFromArrayMethodThrowsDimensionsCreateExceptionIfValueIsNegative()
    {
        $this->expectException(DimensionsCreateException::class);
        $this->expectExceptionMessage('Dimensions width must not be negative');

        new DimensionsFactory()->createDimensionsFromArray(dimensions: ['length' => '20', 'width' => '-15', 'height' => '10']);
    }
}