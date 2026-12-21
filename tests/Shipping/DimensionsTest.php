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

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Shipping\Dimensions;
use Tobento\Service\Cart\Shipping\DimensionsInterface;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;

class DimensionsTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);

        $this->assertInstanceOf(DimensionsInterface::class, $dimensions);
        $this->assertInstanceOf(JsonSerializable::class, $dimensions);
    }

    public function testConstructorWithAllParameters()
    {
        $dimensions = new Dimensions(length: '20.5', width: '15', height: '10', unit: 'mm', numberFactory: new NumberFactory());

        $this->assertSame('20.5', $dimensions->length()->value());
        $this->assertSame('15', $dimensions->width()->value());
        $this->assertSame('10', $dimensions->height()->value());
        $this->assertSame('mm', $dimensions->unit());
    }

    public function testConstructorWithNumberIntAndFloat()
    {
        $dimensions = new Dimensions(length: new Number('20'), width: 15, height: 10.5);

        $this->assertSame('20', $dimensions->length()->value());
        $this->assertSame('15', $dimensions->width()->value());
        $this->assertSame('10.5', $dimensions->height()->value());
    }

    public function testDefaultValues()
    {
        $this->assertSame('cm', new Dimensions(length: 20, width: 15, height: 10)->unit());
    }

    public function testConstructorWithAllUnits()
    {
        foreach (['mm', 'cm', 'm', 'in', 'ft'] as $unit) {
            $this->assertSame($unit, new Dimensions(length: 1, width: 1, height: 1, unit: $unit)->unit());
        }
    }

    public function testConstructorWithZero()
    {
        // e.g. a download without dimensions:
        $this->assertTrue(new Dimensions(length: 0, width: 0, height: 0)->isZero());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfUnitIsUnknown()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown dimensions unit [CM], units are: mm, cm, m, in, ft');

        // near miss, case-sensitive:
        new Dimensions(length: 20, width: 15, height: 10, unit: 'CM');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfValueIsNegative()
    {
        foreach (['length', 'width', 'height'] as $name) {
            try {
                new Dimensions(
                    length: $name === 'length' ? '-0.1' : 1,
                    width: $name === 'width' ? '-0.1' : 1,
                    height: $name === 'height' ? '-0.1' : 1,
                );
                $this->fail('No exception thrown for '.$name);
            } catch (InvalidArgumentException $e) {
                $this->assertSame(sprintf('Dimensions %s must not be negative', $name), $e->getMessage());
            }
        }
    }

    public function testConstructorThrowsNumberCreateExceptionIfValueIsInvalid()
    {
        // thrown by the money service:
        $this->expectException(NumberCreateException::class);

        new Dimensions(length: 'twenty', width: 15, height: 10);
    }

    public function testLengthWidthAndHeightMethods()
    {
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);

        $this->assertSame('20', $dimensions->length()->value());
        $this->assertSame('15', $dimensions->width()->value());
        $this->assertSame('10', $dimensions->height()->value());
    }

    public function testUnitMethod()
    {
        $this->assertSame('in', new Dimensions(length: 20, width: 15, height: 10, unit: 'in')->unit());
    }

    public function testToMethodConvertsToSmallerUnit()
    {
        $dimensions = new Dimensions(length: 20, width: '15.5', height: 10)->to(unit: 'mm');

        $this->assertSame(['length' => '200', 'width' => '155', 'height' => '100', 'unit' => 'mm'], $dimensions->toArray());
    }

    public function testToMethodConvertsToLargerUnit()
    {
        $dimensions = new Dimensions(length: 20, width: '15.5', height: 10)->to(unit: 'm');

        $this->assertSame(['length' => '0.2', 'width' => '0.155', 'height' => '0.1', 'unit' => 'm'], $dimensions->toArray());
    }

    public function testToMethodConvertsImperialUnits()
    {
        $this->assertSame(
            ['length' => '25.4', 'width' => '25.4', 'height' => '25.4', 'unit' => 'cm'],
            new Dimensions(length: 10, width: 10, height: 10, unit: 'in')->to(unit: 'cm')->toArray(),
        );

        $this->assertSame('12', new Dimensions(length: 1, width: 1, height: 1, unit: 'ft')->to(unit: 'in')->length()->value());
    }

    public function testToMethodRoundsToTenDecimals()
    {
        // 20 cm are 7.874015748031… in:
        $this->assertSame('7.874015748', new Dimensions(length: 20, width: 15, height: 10)->to(unit: 'in')->length()->value());
    }

    public function testToMethodReturnsSameInstanceIfSameUnit()
    {
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);

        $this->assertSame($dimensions, $dimensions->to(unit: 'cm'));
    }

    public function testToMethodReturnsNewInstance()
    {
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);
        $newDimensions = $dimensions->to(unit: 'mm');

        $this->assertNotSame($dimensions, $newDimensions);
        $this->assertSame('cm', $dimensions->unit());
        $this->assertSame('20', $dimensions->length()->value());
    }

    public function testToMethodThrowsInvalidArgumentExceptionIfUnitIsUnknown()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown dimensions unit [km]');

        new Dimensions(length: 20, width: 15, height: 10)->to(unit: 'km');
    }

    public function testLongestMethod()
    {
        // whatever side it is:
        $this->assertSame('20', new Dimensions(length: 20, width: 15, height: 10)->longest()->value());
        $this->assertSame('20', new Dimensions(length: 10, width: 15, height: 20)->longest()->value());
        $this->assertSame('20', new Dimensions(length: 15, width: 20, height: 10)->longest()->value());
    }

    public function testLongestMethodComparesNumbersNotStrings()
    {
        // near miss, '9' is greater than '10' as a string:
        $this->assertSame('10', new Dimensions(length: 9, width: 10, height: 2)->longest()->value());
    }

    public function testGirthMethod()
    {
        // 2 × (15 + 10) of the two shorter sides, whatever their order:
        $this->assertSame('50', new Dimensions(length: 20, width: 15, height: 10)->girth()->value());
        $this->assertSame('50', new Dimensions(length: 10, width: 20, height: 15)->girth()->value());
        $this->assertSame('51.0', new Dimensions(length: 20, width: '15.5', height: 10)->girth()->value());
    }

    public function testVolumeMethod()
    {
        // in the unit cubed:
        $this->assertSame('3000', new Dimensions(length: 20, width: 15, height: 10)->volume()->value());
        $this->assertSame('0', new Dimensions(length: 20, width: 15, height: 0)->volume()->value());
    }

    public function testIsZeroMethod()
    {
        $this->assertTrue(new Dimensions(length: 0, width: 0, height: 0)->isZero());
        $this->assertTrue(new Dimensions(length: '0.00', width: 0, height: 0)->isZero());
        // near miss, one side not zero:
        $this->assertFalse(new Dimensions(length: 0, width: 0, height: '0.01')->isZero());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(
            ['length' => '20', 'width' => '15.5', 'height' => '10', 'unit' => 'cm'],
            new Dimensions(length: 20, width: '15.5', height: 10)->toArray(),
        );
    }

    public function testJsonSerializeMethod()
    {
        $this->assertSame(
            '{"length":"1","width":"2","height":"3","unit":"cm"}',
            json_encode(new Dimensions(length: 1, width: 2, height: 3)),
        );
    }
}