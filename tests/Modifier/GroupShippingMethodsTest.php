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

namespace Tobento\Service\Cart\Test\Modifier;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Method\GroupedMethodsInterface;
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\GroupShippingMethods;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Test\Factory;

class GroupShippingMethodsTest extends TestCase
{
    /**
     * Returns a cart with one item per id, calculated with the modifiers.
     *
     * @param array<string, null|MethodsInterface> $items The allowed methods by item id, null for an item not requiring shipping.
     * @param array<int, ModifierInterface> $modifiers
     */
    protected function createCart(array $items, array $modifiers = [new GroupShippingMethods()]): CartInterface
    {
        $itemCart = new class($items) extends AbstractItemCart {
            public function __construct(
                private array $items,
            ) {}

            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                $methods = $this->items[$item->id()];
                $price = Factory::createPriceFactory()->createPrice(gross: '10.00');

                return ResolvedItem::fromItem(item: $item, title: 'Product '.$item->id(), price: $price, total: $price)
                    ->withShipping(shipping: $methods === null ? new Shipping(required: false) : new Shipping(methods: $methods));
            }
        };

        $itemCarts = new ItemCarts()->add(key: 'product', itemCart: $itemCart);
        $cart = Factory::createCartFactory(itemCarts: $itemCarts, modifiers: new Modifiers(...$modifiers))->createCart(id: 'a3f9c2');

        foreach (array_keys($items) as $id) {
            $cart = $cart->withAddedItem(new Item(id: strval($id), cart: 'product'));
        }

        return $cart;
    }

    /**
     * Returns the grouped methods of the cart.
     */
    protected function groupedMethods(CartInterface $cart): GroupedMethodsInterface
    {
        $methods = $cart->shipping()->methods();
        $this->assertInstanceOf(GroupedMethodsInterface::class, $methods);

        return $methods;
    }

    public function testThatImplementsItemsModifierInterface()
    {
        $this->assertInstanceOf(ItemsModifierInterface::class, new GroupShippingMethods());
    }

    public function testModifyItemsMethodGroupsItemsByAllowedMethods()
    {
        // a sofa by forwarder and cushions by post or pickup:
        $methods = $this->groupedMethods($this->createCart([
            'sofa' => new Methods(allowed: ['forwarder']),
            'cushion' => new Methods(allowed: ['post', 'pickup']),
        ]));

        $this->assertSame(['forwarder', 'pickup|post'], array_keys($methods->groups()));
        $this->assertSame(['product-sofa'], $methods->itemKeys(group: 'forwarder'));
        $this->assertSame(['product-cushion'], $methods->itemKeys(group: 'pickup|post'));
        $this->assertSame(['post', 'pickup'], $methods->groups()['pickup|post']->allowed());
    }

    public function testModifyItemsMethodGroupsSameMethodsInAnyOrder()
    {
        $methods = $this->groupedMethods($this->createCart([
            'cushion' => new Methods(allowed: ['post', 'pickup']),
            'pillow' => new Methods(allowed: ['pickup', 'post']),
        ]));

        $this->assertSame(['pickup|post'], array_keys($methods->groups()));
        $this->assertSame(['product-cushion', 'product-pillow'], $methods->itemKeys(group: 'pickup|post'));
    }

    public function testModifyItemsMethodGroupsByExactMethods()
    {
        // near miss, post only is another group, though post is allowed in both:
        $methods = $this->groupedMethods($this->createCart([
            'cushion' => new Methods(allowed: ['post', 'pickup']),
            'book' => new Methods(allowed: ['post']),
        ]));

        $this->assertSame(['pickup|post', 'post'], array_keys($methods->groups()));
    }

    public function testModifyItemsMethodGroupsItemsAllowingAllMethods()
    {
        $methods = $this->groupedMethods($this->createCart([
            'pen' => new Methods(),
            'sofa' => new Methods(allowed: ['forwarder']),
        ]));

        $this->assertSame(['all', 'forwarder'], array_keys($methods->groups()));
        $this->assertNull($methods->groups()['all']->allowed());
        // a group allows all:
        $this->assertNull($methods->allowed());
    }

    public function testModifyItemsMethodGroupsItemsAllowingNoMethod()
    {
        // e.g. no method available, the checkout cannot be completed:
        $methods = $this->groupedMethods($this->createCart([
            'pen' => new Methods(allowed: []),
        ]));

        $this->assertSame(['none'], array_keys($methods->groups()));
        $this->assertSame([], $methods->groups()['none']->allowed());
    }

    public function testModifyItemsMethodKeepsExcludedOfItems()
    {
        // the group key is by the allowed methods, the excluded stay in the group:
        $methods = $this->groupedMethods($this->createCart([
            'cushion' => new Methods(allowed: ['post', 'pickup']),
            'pillow' => new Methods(allowed: ['post', 'pickup'], excluded: ['pickup']),
        ]));

        $this->assertSame(['pickup|post'], array_keys($methods->groups()));
        $this->assertFalse($methods->groups()['pickup|post']->allows(method: 'pickup'));
        $this->assertTrue($methods->groups()['pickup|post']->allows(method: 'post'));
    }

    public function testModifyItemsMethodSkipsItemsNotRequiringShipping()
    {
        // e.g. a licence or a gift card by email:
        $cart = $this->createCart([
            'licence' => null,
            'sofa' => new Methods(allowed: ['forwarder']),
        ]);

        $methods = $this->groupedMethods($cart);

        $this->assertSame(['forwarder'], array_keys($methods->groups()));
        $this->assertTrue($cart->shipping()->required());
    }

    public function testModifyItemsMethodWithoutItemsRequiringShipping()
    {
        $cart = $this->createCart(['licence' => null]);
        $methods = $this->groupedMethods($cart);

        $this->assertSame([], $methods->groups());
        $this->assertFalse($cart->shipping()->required());
    }

    public function testModifyItemsMethodWithoutItems()
    {
        $this->assertSame([], $this->groupedMethods($this->createCart([]))->groups());
    }

    public function testModifyItemsMethodNotAppliedIntersectsMethods()
    {
        // near miss, without the modifier the items allow no common method:
        $cart = $this->createCart(
            items: [
                'sofa' => new Methods(allowed: ['forwarder']),
                'cushion' => new Methods(allowed: ['post', 'pickup']),
            ],
            modifiers: [],
        );

        $this->assertNotInstanceOf(GroupedMethodsInterface::class, $cart->shipping()->methods());
        $this->assertSame([], $cart->shipping()->methods()->allowed());
    }

    public function testModifyItemsMethodWithModifierAfterForAllGroups()
    {
        // e.g. a method excluded for a postcode, by a totals modifier after it:
        $cart = $this->createCart(
            items: [
                'sofa' => new Methods(allowed: ['forwarder']),
                'cushion' => new Methods(allowed: ['post', 'pickup']),
            ],
            modifiers: [
                new GroupShippingMethods(),
                new CallableModifier(
                    totals: fn (CartInterface $cart): CartInterface => $cart->withShipping(
                        $cart->shipping()->withMethods($cart->shipping()->methods()->except('pickup')),
                    ),
                ),
            ],
        );

        $methods = $this->groupedMethods($cart);

        $this->assertSame(['forwarder', 'pickup|post'], array_keys($methods->groups()));
        $this->assertFalse($methods->groups()['pickup|post']->allows(method: 'pickup'));
        $this->assertTrue($methods->groups()['pickup|post']->allows(method: 'post'));
    }

    public function testGroupMethodCanBeOverridden()
    {
        // e.g. grouped by the methods available in a shipping service only, express is not available:
        $modifier = new class() extends GroupShippingMethods {
            protected function group(MethodsInterface $methods): string
            {
                $available = ['post', 'pickup', 'forwarder'];
                $allowed = array_values(array_intersect($available, $methods->allowed() ?? $available));

                return empty($allowed) ? 'none' : implode('|', $allowed);
            }
        };

        $methods = $this->groupedMethods($this->createCart(
            items: [
                'cushion' => new Methods(allowed: ['post', 'express']),
                'book' => new Methods(allowed: ['post']),
            ],
            modifiers: [$modifier],
        ));

        $this->assertSame(['post'], array_keys($methods->groups()));
        $this->assertSame(['product-cushion', 'product-book'], $methods->itemKeys(group: 'post'));
    }
}