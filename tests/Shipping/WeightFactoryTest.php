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
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Exception\WeightCreateException;
use Tobento\Service\Cart\Shipping\Weight;
use Tobento\Service\Cart\Shipping\WeightFactory;
use Tobento\Service\Cart\Shipping\WeightFactoryInterface;
use Tobento\Service\Cart\Shipping\WeightInterface;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;

class WeightFactoryTest extends TestCase
{
    public function testThatImplementsWeightFactoryInterface()
    {
        $this->assertInstanceOf(WeightFactoryInterface::class, new WeightFactory());
    }

    public function testConstructorWithNumberFactory()
    {
        $weight = new WeightFactory(numberFactory: new NumberFactory())->createWeight(value: '0.25');

        $this->assertSame('0.25', $weight->value()->value());
    }

    public function testCreateWeightMethod()
    {
        $weight = new WeightFactory()->createWeight(value: 250, unit: 'g');

        $this->assertInstanceOf(Weight::class, $weight);
        $this->assertSame(['value' => '250', 'unit' => 'g'], $weight->toArray());
    }

    public function testCreateWeightMethodWithDefaultUnit()
    {
        $this->assertSame('kg', new WeightFactory()->createWeight(value: '0.25')->unit());
    }

    public function testCreateWeightMethodWithNumberAndFloat()
    {
        $this->assertSame('2', new WeightFactory()->createWeight(value: new Number('2'))->value()->value());
        $this->assertSame('0.25', new WeightFactory()->createWeight(value: 0.25)->value()->value());
    }

    public function testCreateWeightMethodThrowsWeightCreateExceptionIfUnitIsUnknown()
    {
        try {
            new WeightFactory()->createWeight(value: 1, unit: 'stone');
            $this->fail('No exception thrown');
        } catch (WeightCreateException $e) {
            $this->assertSame('Unknown weight unit [stone], units are: mg, g, kg, t, oz, lb', $e->getMessage());
            // the cause:
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function testCreateWeightMethodThrowsWeightCreateExceptionIfValueIsNegative()
    {
        $this->expectException(WeightCreateException::class);
        $this->expectExceptionMessage('Weight must not be negative');

        new WeightFactory()->createWeight(value: -1);
    }

    public function testCreateWeightMethodThrowsWeightCreateExceptionIfValueIsInvalid()
    {
        try {
            new WeightFactory()->createWeight(value: 'heavy');
            $this->fail('No exception thrown');
        } catch (WeightCreateException $e) {
            // the exception of the money service as the cause:
            $this->assertInstanceOf(NumberCreateException::class, $e->getPrevious());
        }
    }

    public function testCreateWeightFromArrayMethod()
    {
        $weight = new WeightFactory()->createWeightFromArray(weight: ['value' => '250', 'unit' => 'g']);

        $this->assertInstanceOf(WeightInterface::class, $weight);
        $this->assertSame(['value' => '250', 'unit' => 'g'], $weight->toArray());
    }

    public function testCreateWeightFromArrayMethodWithDefaultUnit()
    {
        $this->assertSame('kg', new WeightFactory()->createWeightFromArray(weight: ['value' => '0.25'])->unit());
    }

    public function testCreateWeightFromArrayMethodWithIntAndNumber()
    {
        $this->assertSame('2', new WeightFactory()->createWeightFromArray(weight: ['value' => 2])->value()->value());
        $this->assertSame('2', new WeightFactory()->createWeightFromArray(weight: ['value' => new Number('2')])->value()->value());
    }

    public function testCreateWeightFromArrayMethodWithToArray()
    {
        // as stored:
        $weight = new Weight(value: '1.5', unit: 'lb');

        $this->assertSame($weight->toArray(), new WeightFactory()->createWeightFromArray(weight: $weight->toArray())->toArray());
    }

    public function testCreateWeightFromArrayMethodThrowsWeightCreateExceptionIfValueIsMissingOrInvalidType()
    {
        // a float, as stored values are strings:
        foreach ([['unit' => 'kg'], ['value' => null], ['value' => 0.25], ['value' => ['1']]] as $weight) {
            try {
                new WeightFactory()->createWeightFromArray(weight: $weight);
                $this->fail('No exception thrown for '.json_encode($weight));
            } catch (WeightCreateException $e) {
                $this->assertSame('Weight value must be a numeric string or an integer', $e->getMessage());
            }
        }
    }

    public function testCreateWeightFromArrayMethodThrowsWeightCreateExceptionIfValueIsNotNumeric()
    {
        foreach (['heavy', '', '1e2'] as $value) {
            try {
                new WeightFactory()->createWeightFromArray(weight: ['value' => $value]);
                $this->fail('No exception thrown for '.$value);
            } catch (WeightCreateException $e) {
                $this->assertInstanceOf(NumberCreateException::class, $e->getPrevious());
            }
        }
    }

    public function testCreateWeightFromArrayMethodThrowsWeightCreateExceptionIfUnitIsNotString()
    {
        $this->expectException(WeightCreateException::class);
        $this->expectExceptionMessage('Weight unit must be a string');

        new WeightFactory()->createWeightFromArray(weight: ['value' => '1', 'unit' => 5]);
    }

    public function testCreateWeightFromArrayMethodThrowsWeightCreateExceptionIfUnitIsUnknown()
    {
        $this->expectException(WeightCreateException::class);
        $this->expectExceptionMessage('Unknown weight unit [stone], units are: mg, g, kg, t, oz, lb');

        new WeightFactory()->createWeightFromArray(weight: ['value' => '1', 'unit' => 'stone']);
    }

    public function testCreateWeightFromArrayMethodThrowsWeightCreateExceptionIfValueIsNegative()
    {
        try {
            new WeightFactory()->createWeightFromArray(weight: ['value' => '-1']);
            $this->fail('No exception thrown');
        } catch (WeightCreateException $e) {
            $this->assertSame('Weight must not be negative', $e->getMessage());
            // wrapped once only, the cause is the exception of the weight:
            $this->assertNotInstanceOf(WeightCreateException::class, $e->getPrevious());
        }
    }
}