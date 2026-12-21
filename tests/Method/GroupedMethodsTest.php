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
use Tobento\Service\Cart\Method\GroupedMethodsInterface;
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;

class GroupedMethodsTest extends TestCase
{
    /**
     * Returns a sofa by forwarder and cushions by post or pickup.
     */
    protected function createGroupedMethods(): GroupedMethods
    {
        return new GroupedMethods()
            ->withItem(group: 'forwarder', itemKey: 'product-1', methods: new Methods(allowed: ['forwarder']))
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']));
    }

    public function testThatImplementsInterfaces()
    {
        $methods = new GroupedMethods();

        $this->assertInstanceOf(GroupedMethodsInterface::class, $methods);
        $this->assertInstanceOf(MethodsInterface::class, $methods);
    }

    public function testConstructorWithMethods()
    {
        // the methods for all groups:
        $methods = new GroupedMethods(methods: new Methods(allowed: ['post'], excluded: ['courier']));

        $this->assertSame(['post'], $methods->allowed());
        $this->assertSame(['courier'], $methods->excluded());
    }

    public function testDefaultValues()
    {
        $methods = new GroupedMethods();

        $this->assertSame([], $methods->groups());
        $this->assertNull($methods->allowed());
        $this->assertSame([], $methods->excluded());
        $this->assertTrue($methods->allows(method: 'post'));
    }

    public function testWithItemMethodAddsItemToGroup()
    {
        $groupMethods = new Methods(allowed: ['post']);
        $methods = new GroupedMethods()->withItem(group: 'post', itemKey: 'product-2', methods: $groupMethods);

        $this->assertSame(['post'], array_keys($methods->groups()));
        $this->assertSame(['post'], $methods->groups()['post']->allowed());
        $this->assertSame(['product-2'], $methods->itemKeys(group: 'post'));
    }

    public function testWithItemMethodReturnsNewInstance()
    {
        $methods = new GroupedMethods();
        $newMethods = $methods->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post']));

        $this->assertNotSame($methods, $newMethods);
        $this->assertSame([], $methods->groups());
    }

    public function testWithItemMethodMergesMethodsOfSameGroup()
    {
        // the group allows what all its items allow:
        $methods = new GroupedMethods()
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']))
            ->withItem(group: 'post', itemKey: 'product-3', methods: new Methods(allowed: ['post'], excluded: ['courier']));

        $this->assertSame(['post'], $methods->groups()['post']->allowed());
        $this->assertSame(['courier'], $methods->groups()['post']->excluded());
        $this->assertSame(['product-2', 'product-3'], $methods->itemKeys(group: 'post'));
    }

    public function testWithItemMethodAddsItemKeyOnce()
    {
        $methods = new GroupedMethods()
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post']))
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post']));

        $this->assertSame(['product-2'], $methods->itemKeys(group: 'post'));
    }

    public function testWithItemMethodThrowsInvalidArgumentExceptionIfGroupIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Group and item key must not be empty');

        new GroupedMethods()->withItem(group: ' ', itemKey: 'product-2', methods: new Methods());
    }

    public function testWithItemMethodThrowsInvalidArgumentExceptionIfItemKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Group and item key must not be empty');

        new GroupedMethods()->withItem(group: 'post', itemKey: '', methods: new Methods());
    }

    public function testGroupsMethod()
    {
        $groups = $this->createGroupedMethods()->groups();

        $this->assertSame(['forwarder', 'post'], array_keys($groups));
        $this->assertSame(['forwarder'], $groups['forwarder']->allowed());
        $this->assertSame(['post', 'pickup'], $groups['post']->allowed());
    }

    public function testGroupsMethodWithMethodsForAllGroups()
    {
        $groups = $this->createGroupedMethods()->except('pickup')->groups();

        $this->assertSame(['pickup'], $groups['forwarder']->excluded());
        $this->assertSame(['pickup'], $groups['post']->excluded());
        $this->assertFalse($groups['post']->allows(method: 'pickup'));
    }

    public function testGroupsMethodWithMethodsForAllGroupsAppliesToGroupsAddedLater()
    {
        $groups = new GroupedMethods()
            ->except('pickup')
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']))
            ->groups();

        $this->assertFalse($groups['post']->allows(method: 'pickup'));
        $this->assertTrue($groups['post']->allows(method: 'post'));
    }

    public function testItemKeysMethod()
    {
        $methods = $this->createGroupedMethods();

        $this->assertSame(['product-1'], $methods->itemKeys(group: 'forwarder'));
        $this->assertSame(['product-2'], $methods->itemKeys(group: 'post'));
    }

    public function testItemKeysMethodReturnsEmptyArrayIfGroupNotExists()
    {
        $methods = $this->createGroupedMethods();

        $this->assertSame([], $methods->itemKeys(group: 'courier'));
        // near miss, the group is case-sensitive:
        $this->assertSame([], $methods->itemKeys(group: 'Post'));
    }

    public function testMethodsMethod()
    {
        $allGroupsMethods = new Methods(excluded: ['courier']);

        $this->assertSame($allGroupsMethods, new GroupedMethods(methods: $allGroupsMethods)->methods());
    }

    public function testMethodsMethodWithOnlyAndExcept()
    {
        // the methods for all groups, not merged with the groups:
        $methods = $this->createGroupedMethods()->only('post', 'forwarder')->except('pickup')->methods();

        $this->assertSame(['post', 'forwarder'], $methods->allowed());
        $this->assertSame(['pickup'], $methods->excluded());
    }

    public function testAllowedMethodReturnsAllowedOfAnyGroup()
    {
        $this->assertSame(['forwarder', 'post', 'pickup'], $this->createGroupedMethods()->allowed());
    }

    public function testAllowedMethodReturnsUniqueKeys()
    {
        $methods = new GroupedMethods()
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']))
            ->withItem(group: 'pickup', itemKey: 'product-3', methods: new Methods(allowed: ['pickup']));

        $this->assertSame(['post', 'pickup'], $methods->allowed());
    }

    public function testAllowedMethodReturnsNullIfAGroupAllowsAll()
    {
        $methods = $this->createGroupedMethods()
            ->withItem(group: 'all', itemKey: 'product-3', methods: new Methods());

        $this->assertNull($methods->allowed());
    }

    public function testAllowedMethodWithMethodsForAllGroups()
    {
        $methods = $this->createGroupedMethods()->only('post', 'forwarder');

        $this->assertSame(['forwarder', 'post'], $methods->allowed());
    }

    public function testAllowedMethodReturnsEmptyArrayIfNoGroupAllowsAny()
    {
        // e.g. the items allow no common method:
        $methods = new GroupedMethods()
            ->withItem(group: 'none', itemKey: 'product-2', methods: new Methods(allowed: []));

        $this->assertSame([], $methods->allowed());
    }

    public function testAllowedMethodDoesNotRemoveExcluded()
    {
        // like the methods: the allowed and the excluded are kept apart, allows() checks both:
        $methods = $this->createGroupedMethods()->except('pickup');

        $this->assertSame(['forwarder', 'post', 'pickup'], $methods->allowed());
        $this->assertFalse($methods->allows(method: 'pickup'));
    }

    public function testExcludedMethod()
    {
        $this->assertSame(['pickup'], $this->createGroupedMethods()->except('pickup')->excluded());
    }

    public function testExcludedMethodReturnsExcludedInAllGroupsOnly()
    {
        // excluded by one group only:
        $methods = new GroupedMethods()
            ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(excluded: ['courier']));

        $this->assertSame([], $methods->excluded());
        $this->assertSame(['courier'], $methods->groups()['post']->excluded());
    }

    public function testOnlyMethodAppliesToAllGroups()
    {
        $methods = $this->createGroupedMethods()->only('post');

        $this->assertSame([], $methods->groups()['forwarder']->allowed());
        $this->assertSame(['post'], $methods->groups()['post']->allowed());
        $this->assertFalse($methods->allows(method: 'pickup'));
        $this->assertFalse($methods->allows(method: 'forwarder'));
    }

    public function testOnlyMethodNeverAllowsMore()
    {
        // near miss, a method no group allows:
        $methods = $this->createGroupedMethods()->only('courier');

        $this->assertFalse($methods->allows(method: 'courier'));
        $this->assertSame([], $methods->allowed());
    }

    public function testOnlyMethodReturnsNewInstance()
    {
        $methods = $this->createGroupedMethods();
        $newMethods = $methods->only('post');

        $this->assertNotSame($methods, $newMethods);
        $this->assertTrue($methods->allows(method: 'pickup'));
    }

    public function testExceptMethodAppliesToAllGroups()
    {
        $methods = $this->createGroupedMethods()->except('pickup', 'forwarder');

        $this->assertFalse($methods->groups()['forwarder']->allows(method: 'forwarder'));
        $this->assertFalse($methods->groups()['post']->allows(method: 'pickup'));
        $this->assertTrue($methods->groups()['post']->allows(method: 'post'));
    }

    public function testExceptMethodReturnsNewInstance()
    {
        $methods = $this->createGroupedMethods();
        $newMethods = $methods->except('pickup');

        $this->assertNotSame($methods, $newMethods);
        $this->assertTrue($methods->allows(method: 'pickup'));
    }

    public function testAllowsMethodReturnsTrueIfAnyGroupAllows()
    {
        $methods = $this->createGroupedMethods();

        $this->assertTrue($methods->allows(method: 'forwarder'));
        $this->assertTrue($methods->allows(method: 'pickup'));
    }

    public function testAllowsMethodReturnsFalse()
    {
        $methods = $this->createGroupedMethods();

        $this->assertFalse($methods->allows(method: 'courier'));
        // near miss, the method is case-sensitive:
        $this->assertFalse($methods->allows(method: 'Post'));
    }

    public function testAllowsMethodWithoutGroups()
    {
        $methods = new GroupedMethods(methods: new Methods(allowed: ['post']));

        $this->assertTrue($methods->allows(method: 'post'));
        $this->assertFalse($methods->allows(method: 'pickup'));
    }

    public function testMergeMethodWithMethodsAppliesToAllGroups()
    {
        $methods = $this->createGroupedMethods()->merge(methods: new Methods(excluded: ['pickup']));

        $this->assertSame(['pickup'], $methods->excluded());
        $this->assertFalse($methods->allows(method: 'pickup'));
        $this->assertTrue($methods->allows(method: 'post'));
        // the groups stay:
        $this->assertSame(['forwarder', 'post'], array_keys($methods->groups()));
    }

    public function testMergeMethodWithGroupedMethodsMergesGroups()
    {
        $otherMethods = new GroupedMethods()
            ->withItem(group: 'post', itemKey: 'product-3', methods: new Methods(allowed: ['post']))
            ->withItem(group: 'courier', itemKey: 'product-4', methods: new Methods(allowed: ['courier']));

        $methods = $this->createGroupedMethods()->merge(methods: $otherMethods);

        $this->assertSame(['forwarder', 'post', 'courier'], array_keys($methods->groups()));
        // the same group intersected:
        $this->assertSame(['post'], $methods->groups()['post']->allowed());
        $this->assertSame(['product-2', 'product-3'], $methods->itemKeys(group: 'post'));
        $this->assertSame(['product-4'], $methods->itemKeys(group: 'courier'));
    }

    public function testMergeMethodWithGroupedMethodsAppliesTheirMethodsForAllGroups()
    {
        $methods = $this->createGroupedMethods()->merge(methods: new GroupedMethods()->except('pickup'));

        $this->assertSame(['pickup'], $methods->excluded());
        $this->assertFalse($methods->allows(method: 'pickup'));
        $this->assertTrue($methods->allows(method: 'post'));
    }

    public function testMergeMethodWithGroupedMethodsAppliesTheirOnlyToAllGroups()
    {
        // also to the groups the other does not have:
        $otherMethods = new GroupedMethods()
            ->only('post')
            ->withItem(group: 'courier', itemKey: 'product-4', methods: new Methods(allowed: ['courier', 'post']));

        $methods = $this->createGroupedMethods()->merge(methods: $otherMethods);

        $this->assertSame([], $methods->groups()['forwarder']->allowed());
        $this->assertSame(['post'], $methods->groups()['post']->allowed());
        $this->assertSame(['post'], $methods->groups()['courier']->allowed());
        $this->assertFalse($methods->allows(method: 'pickup'));
    }

    public function testMergeMethodReturnsNewInstance()
    {
        $methods = $this->createGroupedMethods();
        $newMethods = $methods->merge(methods: new Methods(excluded: ['pickup']));
        $newGroupedMethods = $methods->merge(methods: new GroupedMethods()->withItem(group: 'courier', itemKey: 'product-4', methods: new Methods()));

        $this->assertNotSame($methods, $newMethods);
        $this->assertNotSame($methods, $newGroupedMethods);
        $this->assertTrue($methods->allows(method: 'pickup'));
        $this->assertSame(['forwarder', 'post'], array_keys($methods->groups()));
    }
}