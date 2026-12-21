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
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;
use Tobento\Service\Cart\Shipping\Dimensions;
use Tobento\Service\Cart\Shipping\DimensionsInterface;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Cart\Shipping\Weight;
use Tobento\Service\Cart\Shipping\WeightInterface;

class ShippingTest extends TestCase
{
    public function testThatImplementsShippingInterface()
    {
        $this->assertInstanceOf(ShippingInterface::class, new Shipping());
    }

    public function testConstructorWithAllParameters()
    {
        $methods = new Methods(allowed: ['post', 'pickup']);
        $shipping = new Shipping(required: false, methods: $methods);

        $this->assertFalse($shipping->required());
        $this->assertSame($methods, $shipping->methods());
    }

    public function testDefaultValues()
    {
        $shipping = new Shipping();

        $this->assertTrue($shipping->required());
        $this->assertInstanceOf(MethodsInterface::class, $shipping->methods());
        // all methods allowed:
        $this->assertNull($shipping->methods()->allowed());
        // zero if unknown:
        $this->assertInstanceOf(WeightInterface::class, $shipping->weight());
        $this->assertTrue($shipping->weight()->isZero());
        $this->assertSame('kg', $shipping->weight()->unit());
        $this->assertInstanceOf(DimensionsInterface::class, $shipping->dimensions());
        $this->assertTrue($shipping->dimensions()->isZero());
        $this->assertSame('cm', $shipping->dimensions()->unit());
    }

    public function testRequiredMethod()
    {
        $this->assertTrue(new Shipping(required: true)->required());
        $this->assertFalse(new Shipping(required: false)->required());
    }

    public function testWithRequiredMethodReturnsNewInstance()
    {
        $shipping = new Shipping();
        $newShipping = $shipping->withRequired(required: false);

        $this->assertNotSame($shipping, $newShipping);
        $this->assertTrue($shipping->required());
        $this->assertFalse($newShipping->required());
    }

    public function testMethodsMethod()
    {
        $methods = new Methods(allowed: ['post']);

        $this->assertSame($methods, new Shipping(methods: $methods)->methods());
    }

    public function testWithMethodsMethodReturnsNewInstance()
    {
        $shipping = new Shipping();
        $methods = new Methods(allowed: ['post']);
        $newShipping = $shipping->withMethods(methods: $methods);

        $this->assertNotSame($shipping, $newShipping);
        $this->assertNull($shipping->methods()->allowed());
        $this->assertSame($methods, $newShipping->methods());
    }

    public function testWithMethodsMethodReplacesMethods()
    {
        // not merged, e.g. by a modifier:
        $shipping = new Shipping(methods: new Methods(allowed: ['forwarder']))->withMethods(methods: new Methods(allowed: ['post']));

        $this->assertSame(['post'], $shipping->methods()->allowed());
    }

    public function testAllowsMethodReturnsTrue()
    {
        $this->assertTrue(new Shipping(methods: new Methods(allowed: ['post', 'pickup']))->allows(method: 'pickup'));
    }

    public function testAllowsMethodReturnsFalse()
    {
        $shipping = new Shipping(methods: new Methods(allowed: ['post', 'pickup'], excluded: ['pickup']));

        $this->assertFalse($shipping->allows(method: 'pickup'));
        $this->assertFalse($shipping->allows(method: 'forwarder'));
        // near miss, case-sensitive:
        $this->assertFalse($shipping->allows(method: 'Post'));
    }

    public function testWeightMethod()
    {
        $weight = new Weight(value: '0.25', unit: 'kg');

        $this->assertSame($weight, new Shipping()->withWeight(weight: $weight)->weight());
    }

    public function testWithWeightMethodReturnsNewInstance()
    {
        $shipping = new Shipping();
        $newShipping = $shipping->withWeight(weight: new Weight(value: '0.25', unit: 'kg'));

        $this->assertNotSame($shipping, $newShipping);
        $this->assertTrue($shipping->weight()->isZero());
        $this->assertSame('0.25', $newShipping->weight()->value()->value());
    }

    public function testDimensionsMethod()
    {
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);

        $this->assertSame($dimensions, new Shipping()->withDimensions(dimensions: $dimensions)->dimensions());
    }

    public function testWithDimensionsMethodReturnsNewInstance()
    {
        $shipping = new Shipping();
        $newShipping = $shipping->withDimensions(dimensions: new Dimensions(length: 20, width: 15, height: 10));

        $this->assertNotSame($shipping, $newShipping);
        $this->assertTrue($shipping->dimensions()->isZero());
        $this->assertSame('20', $newShipping->dimensions()->length()->value());
    }

    public function testMergeMethodMergesMethods()
    {
        // e.g. of two items: allowed intersected, excluded combined:
        $shipping = new Shipping(methods: new Methods(allowed: ['post', 'pickup'], excluded: ['express']))
            ->merge(shipping: new Shipping(methods: new Methods(allowed: ['pickup', 'courier'], excluded: ['forwarder'])));

        $this->assertTrue($shipping->required());
        $this->assertSame(['pickup'], $shipping->methods()->allowed());
        $this->assertSame(['express', 'forwarder'], $shipping->methods()->excluded());
    }

    public function testMergeMethodIgnoresShippingNotRequired()
    {
        // e.g. a licence: its methods do not restrict the others:
        $shipping = new Shipping(methods: new Methods(allowed: ['post']));
        $merged = $shipping->merge(shipping: new Shipping(required: false, methods: new Methods(allowed: [])));

        $this->assertSame($shipping, $merged);
        $this->assertSame(['post'], $merged->methods()->allowed());
    }

    public function testMergeMethodTakesMethodsIfNotRequired()
    {
        // e.g. the cart starts with a shipping not required, the first item requiring shipping sets the methods:
        $methods = new Methods(allowed: ['post']);
        $shipping = new Shipping(required: false, methods: new Methods(allowed: ['forwarder']))
            ->merge(shipping: new Shipping(methods: $methods));

        $this->assertTrue($shipping->required());
        $this->assertSame($methods, $shipping->methods());
    }

    public function testMergeMethodOfItems()
    {
        // as the cart does: a licence, a pen by post or pickup, a book by post:
        $shipping = new Shipping(required: false)
            ->merge(shipping: new Shipping(required: false))
            ->merge(shipping: new Shipping(methods: new Methods(allowed: ['post', 'pickup'])))
            ->merge(shipping: new Shipping(methods: new Methods(allowed: ['post'])));

        $this->assertTrue($shipping->required());
        $this->assertSame(['post'], $shipping->methods()->allowed());
    }

    public function testMergeMethodOfItemsNotRequired()
    {
        $shipping = new Shipping(required: false)
            ->merge(shipping: new Shipping(required: false))
            ->merge(shipping: new Shipping(required: false));

        $this->assertFalse($shipping->required());
    }

    public function testMergeMethodKeepsWeightAndDimensions()
    {
        // weight and dimensions are per piece, totalled by the shipping methods:
        $weight = new Weight(value: '1', unit: 'kg');
        $dimensions = new Dimensions(length: 20, width: 15, height: 10);

        $shipping = new Shipping()->withWeight(weight: $weight)->withDimensions(dimensions: $dimensions)
            ->merge(shipping: new Shipping()->withWeight(weight: new Weight(value: '2', unit: 'kg')));

        $this->assertSame($weight, $shipping->weight());
        $this->assertSame($dimensions, $shipping->dimensions());
    }

    public function testMergeMethodReturnsNewInstance()
    {
        $shipping = new Shipping(methods: new Methods(allowed: ['post', 'pickup']));
        $newShipping = $shipping->merge(shipping: new Shipping(methods: new Methods(allowed: ['post'])));

        $this->assertNotSame($shipping, $newShipping);
        $this->assertSame(['post', 'pickup'], $shipping->methods()->allowed());
    }
}