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

namespace Tobento\Service\Cart\Test\Payment;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Payment\PaymentInterface;

class PaymentTest extends TestCase
{
    public function testThatImplementsPaymentInterface()
    {
        $this->assertInstanceOf(PaymentInterface::class, new Payment());
    }

    public function testConstructorWithAllParameters()
    {
        $methods = new Methods(allowed: ['invoice', 'card']);
        $payment = new Payment(required: false, methods: $methods);

        $this->assertFalse($payment->required());
        $this->assertSame($methods, $payment->methods());
    }

    public function testDefaultValues()
    {
        $payment = new Payment();

        $this->assertTrue($payment->required());
        $this->assertInstanceOf(MethodsInterface::class, $payment->methods());
        // all methods allowed:
        $this->assertNull($payment->methods()->allowed());
        $this->assertTrue($payment->allows(method: 'invoice'));
    }

    public function testRequiredMethod()
    {
        $this->assertTrue(new Payment(required: true)->required());
        $this->assertFalse(new Payment(required: false)->required());
    }

    public function testWithRequiredMethodReturnsNewInstance()
    {
        $payment = new Payment();
        $newPayment = $payment->withRequired(required: false);

        $this->assertNotSame($payment, $newPayment);
        $this->assertTrue($payment->required());
        $this->assertFalse($newPayment->required());
    }

    public function testWithRequiredMethodKeepsMethods()
    {
        $methods = new Methods(allowed: ['invoice']);

        $this->assertSame($methods, new Payment(methods: $methods)->withRequired(required: false)->methods());
    }

    public function testMethodsMethod()
    {
        $methods = new Methods(allowed: ['invoice']);

        $this->assertSame($methods, new Payment(methods: $methods)->methods());
    }

    public function testWithMethodsMethodReturnsNewInstance()
    {
        $payment = new Payment();
        $methods = new Methods(allowed: ['card']);
        $newPayment = $payment->withMethods(methods: $methods);

        $this->assertNotSame($payment, $newPayment);
        $this->assertNull($payment->methods()->allowed());
        $this->assertSame($methods, $newPayment->methods());
    }

    public function testWithMethodsMethodReplacesMethods()
    {
        // not merged, e.g. by a modifier:
        $payment = new Payment(methods: new Methods(allowed: ['invoice']))->withMethods(methods: new Methods(allowed: ['card']));

        $this->assertSame(['card'], $payment->methods()->allowed());
        $this->assertTrue($payment->required());
    }

    public function testAllowsMethodReturnsTrue()
    {
        $this->assertTrue(new Payment(methods: new Methods(allowed: ['invoice', 'card']))->allows(method: 'card'));
    }

    public function testAllowsMethodReturnsFalse()
    {
        $payment = new Payment(methods: new Methods(allowed: ['invoice', 'card'], excluded: ['card']));

        $this->assertFalse($payment->allows(method: 'card'));
        $this->assertFalse($payment->allows(method: 'twint'));
        // near miss, case-sensitive:
        $this->assertFalse($payment->allows(method: 'Invoice'));
    }

    public function testAllowsMethodIfNotRequired()
    {
        // the methods are checked anyway, the checkout skips the payment if not required:
        $payment = new Payment(required: false, methods: new Methods(allowed: ['invoice']));

        $this->assertTrue($payment->allows(method: 'invoice'));
        $this->assertFalse($payment->allows(method: 'card'));
    }

    public function testMergeMethodMergesMethods()
    {
        // e.g. of two items: allowed intersected, excluded combined:
        $payment = new Payment(methods: new Methods(allowed: ['invoice', 'card'], excluded: ['twint']))
            ->merge(payment: new Payment(methods: new Methods(allowed: ['card', 'prepayment'], excluded: ['cash'])));

        $this->assertSame(['card'], $payment->methods()->allowed());
        $this->assertSame(['twint', 'cash'], $payment->methods()->excluded());
    }

    public function testMergeMethodKeepsRequired()
    {
        // the required state of the cart is set by its total, not by the items:
        $this->assertTrue(new Payment(required: true)->merge(payment: new Payment(required: false))->required());
        $this->assertFalse(new Payment(required: false)->merge(payment: new Payment(required: true))->required());
    }

    public function testMergeMethodWithNoCommonMethod()
    {
        // e.g. an item by invoice only and an item by card only:
        $payment = new Payment(methods: new Methods(allowed: ['invoice']))
            ->merge(payment: new Payment(methods: new Methods(allowed: ['card'])));

        $this->assertSame([], $payment->methods()->allowed());
        $this->assertFalse($payment->allows(method: 'invoice'));
    }

    public function testMergeMethodReturnsNewInstance()
    {
        $payment = new Payment(methods: new Methods(allowed: ['invoice', 'card']));
        $newPayment = $payment->merge(payment: new Payment(methods: new Methods(allowed: ['card'])));

        $this->assertNotSame($payment, $newPayment);
        $this->assertSame(['invoice', 'card'], $payment->methods()->allowed());
    }
}