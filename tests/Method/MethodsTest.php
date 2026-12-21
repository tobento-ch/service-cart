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

namespace Tobento\Service\Cart\Test\Method;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Method\GroupedMethods;
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;

class MethodsTest extends TestCase
{
    public function testThatImplementsMethodsInterface()
    {
        $this->assertInstanceOf(MethodsInterface::class, new Methods());
    }

    public function testConstructorWithAllParameters()
    {
        $methods = new Methods(allowed: ['post', 'pickup'], excluded: ['courier']);

        $this->assertSame(['post', 'pickup'], $methods->allowed());
        $this->assertSame(['courier'], $methods->excluded());
    }

    public function testDefaultValues()
    {
        $methods = new Methods();

        // null allows all:
        $this->assertNull($methods->allowed());
        $this->assertSame([], $methods->excluded());
        $this->assertTrue($methods->allows(method: 'post'));
    }

    public function testConstructorWithEmptyAllowed()
    {
        // near miss of null, allows none:
        $methods = new Methods(allowed: []);

        $this->assertSame([], $methods->allowed());
        $this->assertFalse($methods->allows(method: 'post'));
    }

    public function testConstructorReturnsUniqueListOfKeys()
    {
        // e.g. from a config or a product with keys:
        $methods = new Methods(allowed: ['a' => 'post', 'b' => 'pickup', 'c' => 'post'], excluded: [3 => 'courier', 5 => 'courier']);

        $this->assertSame(['post', 'pickup'], $methods->allowed());
        $this->assertSame(['courier'], $methods->excluded());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfAllowedKeyIsInvalid()
    {
        foreach ([[''], [' '], [1], [null], [['post']]] as $allowed) {
            try {
                new Methods(allowed: $allowed);
                $this->fail('No exception thrown for '.json_encode($allowed));
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Method key must be a non-empty string', $e->getMessage());
            }
        }
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfExcludedKeyIsInvalid()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Method key must be a non-empty string');

        new Methods(excluded: ['courier', '']);
    }

    public function testAllowedMethod()
    {
        $this->assertSame(['post'], new Methods(allowed: ['post'])->allowed());
    }

    public function testExcludedMethod()
    {
        $this->assertSame(['courier'], new Methods(excluded: ['courier'])->excluded());
    }

    public function testOnlyMethodAllowsOnlySpecifiedMethods()
    {
        $methods = new Methods()->only('post', 'pickup');

        $this->assertSame(['post', 'pickup'], $methods->allowed());
        $this->assertTrue($methods->allows(method: 'post'));
        $this->assertFalse($methods->allows(method: 'courier'));
    }

    public function testOnlyMethodIntersectsAllowed()
    {
        $methods = new Methods(allowed: ['post', 'pickup'])->only('pickup', 'courier');

        // never allows more, e.g. courier:
        $this->assertSame(['pickup'], $methods->allowed());
        $this->assertFalse($methods->allows(method: 'courier'));
    }

    public function testOnlyMethodWithoutMethodsAllowsNone()
    {
        // only nothing:
        $methods = new Methods()->only();

        $this->assertSame([], $methods->allowed());
        $this->assertFalse($methods->allows(method: 'post'));
    }

    public function testOnlyMethodReturnsNewInstance()
    {
        $methods = new Methods();
        $newMethods = $methods->only('post');

        $this->assertNotSame($methods, $newMethods);
        $this->assertNull($methods->allowed());
    }

    public function testOnlyMethodThrowsInvalidArgumentExceptionIfMethodIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Method key must be a non-empty string');

        new Methods()->only('post', ' ');
    }

    public function testExceptMethodExcludesMethods()
    {
        $methods = new Methods(allowed: ['post', 'pickup'])->except('pickup');

        $this->assertSame(['pickup'], $methods->excluded());
        $this->assertFalse($methods->allows(method: 'pickup'));
        $this->assertTrue($methods->allows(method: 'post'));
    }

    public function testExceptMethodCombinesExcluded()
    {
        $methods = new Methods(excluded: ['courier'])->except('pickup', 'courier');

        $this->assertSame(['courier', 'pickup'], $methods->excluded());
    }

    public function testExceptMethodWithoutMethodsExcludesNone()
    {
        $methods = new Methods(excluded: ['courier'])->except();

        $this->assertSame(['courier'], $methods->excluded());
    }

    public function testExceptMethodReturnsNewInstance()
    {
        $methods = new Methods();
        $newMethods = $methods->except('courier');

        $this->assertNotSame($methods, $newMethods);
        $this->assertSame([], $methods->excluded());
    }

    public function testExceptMethodThrowsInvalidArgumentExceptionIfMethodIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Method key must be a non-empty string');

        new Methods()->except('');
    }

    public function testAllowsMethodReturnsTrue()
    {
        $this->assertTrue(new Methods(allowed: ['post', 'pickup'])->allows(method: 'pickup'));
        $this->assertTrue(new Methods(excluded: ['courier'])->allows(method: 'post'));
    }

    public function testAllowsMethodReturnsFalse()
    {
        $methods = new Methods(allowed: ['post', 'pickup']);

        $this->assertFalse($methods->allows(method: 'courier'));
        // near misses, the key is case-sensitive and not trimmed:
        $this->assertFalse($methods->allows(method: 'Post'));
        $this->assertFalse($methods->allows(method: ' post'));
    }

    public function testAllowsMethodReturnsFalseIfExcludedAndAllowed()
    {
        // excluded wins:
        $methods = new Methods(allowed: ['post', 'pickup'], excluded: ['post']);

        $this->assertFalse($methods->allows(method: 'post'));
        $this->assertTrue($methods->allows(method: 'pickup'));
    }

    public function testMergeMethodIntersectsAllowedAndCombinesExcluded()
    {
        $methods = new Methods(allowed: ['post', 'pickup', 'courier'], excluded: ['express'])
            ->merge(methods: new Methods(allowed: ['courier', 'post'], excluded: ['pickup']));

        // in the order of the merged into:
        $this->assertSame(['post', 'courier'], $methods->allowed());
        $this->assertSame(['express', 'pickup'], $methods->excluded());
    }

    public function testMergeMethodWithAllAllowed()
    {
        $this->assertSame(['post'], new Methods()->merge(methods: new Methods(allowed: ['post']))->allowed());
        $this->assertSame(['post'], new Methods(allowed: ['post'])->merge(methods: new Methods())->allowed());
        $this->assertNull(new Methods()->merge(methods: new Methods())->allowed());
    }

    public function testMergeMethodWithNoCommonMethod()
    {
        // e.g. a sofa by forwarder and cushions by post:
        $methods = new Methods(allowed: ['forwarder'])->merge(methods: new Methods(allowed: ['post']));

        $this->assertSame([], $methods->allowed());
        $this->assertFalse($methods->allows(method: 'post'));
    }

    public function testMergeMethodWithGroupedMethods()
    {
        // the groups are lost: allowed in any group, and excluded in all groups:
        $groupedMethods = new GroupedMethods()
            ->withItem(group: 'forwarder', itemKey: 'product-1', methods: new Methods(allowed: ['forwarder']))
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']))
            ->except('pickup');

        $methods = new Methods()->merge(methods: $groupedMethods);

        $this->assertSame(['forwarder', 'post', 'pickup'], $methods->allowed());
        $this->assertSame(['pickup'], $methods->excluded());
        $this->assertFalse($methods->allows(method: 'pickup'));
    }

    public function testMergeMethodReturnsNewInstance()
    {
        $methods = new Methods();
        $newMethods = $methods->merge(methods: new Methods(allowed: ['post'], excluded: ['courier']));

        $this->assertNotSame($methods, $newMethods);
        $this->assertNull($methods->allowed());
        $this->assertSame([], $methods->excluded());
    }
}