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
use Tobento\Service\Cart\Shipping\Weight;
use Tobento\Service\Cart\Shipping\WeightInterface;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;

class WeightTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $weight = new Weight(value: '0.25');

        $this->assertInstanceOf(WeightInterface::class, $weight);
        $this->assertInstanceOf(JsonSerializable::class, $weight);
    }

    public function testConstructorWithAllParameters()
    {
        $weight = new Weight(value: '250', unit: 'g', numberFactory: new NumberFactory());

        $this->assertSame('250', $weight->value()->value());
        $this->assertSame('g', $weight->unit());
    }

    public function testConstructorWithNumberIntAndFloat()
    {
        $this->assertSame('2', new Weight(value: new Number('2'))->value()->value());
        $this->assertSame('2', new Weight(value: 2)->value()->value());
        $this->assertSame('0.25', new Weight(value: 0.25)->value()->value());
    }

    public function testDefaultValues()
    {
        $this->assertSame('kg', new Weight(value: '0.25')->unit());
    }

    public function testConstructorWithAllUnits()
    {
        foreach (['mg', 'g', 'kg', 't', 'oz', 'lb'] as $unit) {
            $this->assertSame($unit, new Weight(value: 1, unit: $unit)->unit());
        }
    }

    public function testConstructorWithZero()
    {
        // e.g. unknown or a download:
        $this->assertTrue(new Weight(value: 0)->isZero());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfUnitIsUnknown()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown weight unit [KG], units are: mg, g, kg, t, oz, lb');

        // near miss, case-sensitive:
        new Weight(value: 1, unit: 'KG');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfValueIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Weight must not be negative');

        new Weight(value: '-0.01');
    }

    public function testConstructorThrowsNumberCreateExceptionIfValueIsInvalid()
    {
        // thrown by the money service:
        $this->expectException(NumberCreateException::class);

        new Weight(value: 'heavy');
    }

    public function testValueMethod()
    {
        $this->assertSame('0.25', new Weight(value: '0.25')->value()->value());
    }

    public function testUnitMethod()
    {
        $this->assertSame('lb', new Weight(value: 1, unit: 'lb')->unit());
    }

    public function testToMethodConvertsUnits()
    {
        $this->assertSame(['value' => '250', 'unit' => 'g'], new Weight(value: '0.25')->to(unit: 'g')->toArray());
        $this->assertSame('0.5', new Weight(value: 500, unit: 'mg')->to(unit: 'g')->value()->value());
        $this->assertSame('2000', new Weight(value: 2, unit: 't')->to(unit: 'kg')->value()->value());
        $this->assertSame('0.45359237', new Weight(value: 1, unit: 'lb')->to(unit: 'kg')->value()->value());
    }

    public function testToMethodRoundsToTenDecimals()
    {
        // 0.25 kg are 0.551155655462… lb:
        $this->assertSame('0.5511556555', new Weight(value: '0.25')->to(unit: 'lb')->value()->value());
    }

    public function testToMethodReturnsSameInstanceIfSameUnit()
    {
        $weight = new Weight(value: '0.25');

        $this->assertSame($weight, $weight->to(unit: 'kg'));
    }

    public function testToMethodReturnsNewInstance()
    {
        $weight = new Weight(value: '0.25');
        $newWeight = $weight->to(unit: 'g');

        $this->assertNotSame($weight, $newWeight);
        $this->assertSame(['value' => '0.25', 'unit' => 'kg'], $weight->toArray());
    }

    public function testToMethodThrowsInvalidArgumentExceptionIfUnitIsUnknown()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown weight unit [stone]');

        new Weight(value: 1)->to(unit: 'stone');
    }

    public function testPlusMethodInThisUnit()
    {
        // in the unit of the weight added to:
        $this->assertSame(['value' => '0.75', 'unit' => 'kg'], new Weight(value: '0.25')->plus(new Weight(value: 500, unit: 'g'))->toArray());
        $this->assertSame(['value' => '750', 'unit' => 'g'], new Weight(value: 500, unit: 'g')->plus(new Weight(value: '0.25'))->toArray());
    }

    public function testPlusMethodWithSameUnit()
    {
        $this->assertSame('1.25', new Weight(value: 1)->plus(new Weight(value: '0.25'))->value()->value());
    }

    public function testPlusMethodReturnsNewInstance()
    {
        $weight = new Weight(value: 1);
        $newWeight = $weight->plus(new Weight(value: 1));

        $this->assertNotSame($weight, $newWeight);
        $this->assertSame('1', $weight->value()->value());
    }

    public function testMultiplyMethod()
    {
        // e.g. the weight per piece by the quantity:
        $this->assertSame(['value' => '0.75', 'unit' => 'kg'], new Weight(value: '0.25')->multiply(multiplier: 3)->toArray());
        $this->assertSame('0.375', new Weight(value: '0.25')->multiply(multiplier: '1.5')->value()->value());
        $this->assertSame('0.50', new Weight(value: '0.25')->multiply(multiplier: new Number('2'))->value()->value());
    }

    public function testMultiplyMethodByZero()
    {
        $this->assertTrue(new Weight(value: '0.25')->multiply(multiplier: 0)->isZero());
    }

    public function testMultiplyMethodReturnsNewInstance()
    {
        $weight = new Weight(value: '0.25');
        $newWeight = $weight->multiply(multiplier: 2);

        $this->assertNotSame($weight, $newWeight);
        $this->assertSame('0.25', $weight->value()->value());
    }

    public function testMultiplyMethodThrowsInvalidArgumentExceptionIfNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Weight must not be negative');

        new Weight(value: '0.25')->multiply(multiplier: -1);
    }

    public function testCompareMethod()
    {
        $this->assertSame(0, new Weight(value: 1)->compare(new Weight(value: 1000, unit: 'g')));
        $this->assertSame(1, new Weight(value: 1)->compare(new Weight(value: 999, unit: 'g')));
        $this->assertSame(-1, new Weight(value: 999, unit: 'g')->compare(new Weight(value: 1)));
        // 16 oz are 1 lb:
        $this->assertSame(0, new Weight(value: 16, unit: 'oz')->compare(new Weight(value: 1, unit: 'lb')));
        // near miss, 1 lb is a little more than 0.45 kg:
        $this->assertSame(1, new Weight(value: 1, unit: 'lb')->compare(new Weight(value: '0.45')));
    }

    public function testIsZeroMethod()
    {
        $this->assertTrue(new Weight(value: 0)->isZero());
        $this->assertTrue(new Weight(value: '0.0')->isZero());
        // near miss:
        $this->assertFalse(new Weight(value: '0.001', unit: 'mg')->isZero());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(['value' => '0.25', 'unit' => 'kg'], new Weight(value: '0.25')->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $this->assertSame('{"value":"0.25","unit":"kg"}', json_encode(new Weight(value: '0.25')));
    }
}