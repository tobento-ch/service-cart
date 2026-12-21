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

namespace Tobento\Service\Cart\Test\Item;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCartInterface;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Test\Factory;

class AbstractItemCartTest extends TestCase
{
    /**
     * An item cart resolving any item as 'Pen' at 4.50, or null for the id 'unknown'.
     */
    protected function createItemCart(bool $updatable = true, bool $removable = true): AbstractItemCart
    {
        return new class($updatable, $removable) extends AbstractItemCart {
            public function __construct(
                protected bool $updatable,
                protected bool $removable,
            ) {}

            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                if ($item->id() === 'unknown') {
                    $cart->messages()->add(level: 'error', message: 'The product is not available.');
                    return null;
                }

                $price = Factory::createPriceFactory()->createPrice(gross: '4.50');

                return ResolvedItem::fromItem(item: $item, title: 'Pen', price: $price, total: $price)
                    ->withUpdatable(updatable: $this->updatable)
                    ->withRemovable(removable: $this->removable);
            }
        };
    }

    protected function createCart(AbstractItemCart $itemCart): CartInterface
    {
        $itemCarts = new ItemCarts()->add(key: 'product', itemCart: $itemCart);

        return Factory::createCartFactory(itemCarts: $itemCarts)->createCart(id: 'a3f9c2');
    }

    public function testThatImplementsItemCartInterface()
    {
        $this->assertInstanceOf(ItemCartInterface::class, $this->createItemCart());
    }

    public function testAddMethodReturnsResolvedItem()
    {
        $itemCart = $this->createItemCart();

        $resolvedItem = $itemCart->add(cart: $this->createCart(itemCart: $itemCart), item: new Item(id: '1', cart: 'product', quantity: 2));

        $this->assertInstanceOf(ResolvedItemInterface::class, $resolvedItem);
        $this->assertSame('Pen', $resolvedItem->title());
        $this->assertSame(2, $resolvedItem->quantity());
    }

    public function testAddMethodAddsQuantityToExistingItem()
    {
        $itemCart = $this->createItemCart();
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $resolvedItem = $itemCart->add(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 3));

        $this->assertSame(5, $resolvedItem?->quantity());
    }

    public function testAddMethodDoesNotMergeItemOfOtherKey()
    {
        $itemCart = $this->createItemCart();
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $resolvedItem = $itemCart->add(cart: $cart, item: new Item(id: '2', cart: 'product', quantity: 3));

        $this->assertSame(3, $resolvedItem?->quantity());
    }

    public function testAddMethodReturnsNullWithMessageIfExistingItemIsNotUpdatable()
    {
        $itemCart = $this->createItemCart(updatable: false);
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 1));

        $this->assertNull($itemCart->add(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 1)));
        $this->assertSame('notice', $cart->messages()->first()?->level());
        $this->assertSame(':title is already in your cart.', $cart->messages()->first()?->message());
        $this->assertSame([':title' => 'Pen'], $cart->messages()->first()?->parameters());
    }

    public function testAddMethodAddsNewItemEvenIfNotUpdatable()
    {
        $itemCart = $this->createItemCart(updatable: false);

        $resolvedItem = $itemCart->add(cart: $this->createCart(itemCart: $itemCart), item: new Item(id: '1', cart: 'product', quantity: 1));

        $this->assertSame(1, $resolvedItem?->quantity());
        $this->assertFalse($resolvedItem?->updatable());
    }

    public function testAddMethodReturnsNullIfItemCannotBeResolved()
    {
        $itemCart = $this->createItemCart();
        $cart = $this->createCart(itemCart: $itemCart);

        $this->assertNull($itemCart->add(cart: $cart, item: new Item(id: 'unknown', cart: 'product')));
        $this->assertSame('The product is not available.', $cart->messages()->first()?->message());
    }

    public function testAddMethodUsesOverriddenMerge()
    {
        // e.g. tickets, where adding again sets the number of tickets:
        $itemCart = new class() extends AbstractItemCart {
            protected function merge(ItemInterface $item, null|ResolvedItemInterface $existing): ItemInterface
            {
                return $item;
            }

            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                $price = Factory::createPriceFactory()->createPrice(gross: '25.00');

                return ResolvedItem::fromItem(item: $item, title: 'Ticket', price: $price, total: $price);
            }
        };

        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $this->assertSame(3, $itemCart->add(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 3))?->quantity());
    }

    public function testUpdateMethodReturnsResolvedItemWithQuantityAsGiven()
    {
        $itemCart = $this->createItemCart();
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $resolvedItem = $itemCart->update(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 5));

        // replaced, not added:
        $this->assertSame(5, $resolvedItem?->quantity());
    }

    public function testUpdateMethodReturnsResolvedItemIfNoneExists()
    {
        $itemCart = $this->createItemCart();

        $resolvedItem = $itemCart->update(cart: $this->createCart(itemCart: $itemCart), item: new Item(id: '1', cart: 'product', quantity: 2));

        $this->assertSame(2, $resolvedItem?->quantity());
    }

    public function testUpdateMethodReturnsNullWithMessageIfQuantityOfNotUpdatableItemChanges()
    {
        $itemCart = $this->createItemCart(updatable: false);
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 1));

        $this->assertNull($itemCart->update(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 2)));
        $this->assertSame('notice', $cart->messages()->first()?->level());
        $this->assertSame('The quantity of :title cannot be changed.', $cart->messages()->first()?->message());
        $this->assertSame([':title' => 'Pen'], $cart->messages()->first()?->parameters());
    }

    public function testUpdateMethodReturnsResolvedItemIfQuantityOfNotUpdatableItemIsTheSame()
    {
        // e.g. loaded from storage:
        $itemCart = $this->createItemCart(updatable: false);
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 1));

        $this->assertSame(1, $itemCart->update(cart: $cart, item: new Item(id: '1', cart: 'product', quantity: 1))?->quantity());
        $this->assertNull($cart->messages()->first());
    }

    public function testUpdateMethodReturnsNullIfItemCannotBeResolved()
    {
        $itemCart = $this->createItemCart();
        $cart = $this->createCart(itemCart: $itemCart);

        $this->assertNull($itemCart->update(cart: $cart, item: new Item(id: 'unknown', cart: 'product')));
        $this->assertSame('The product is not available.', $cart->messages()->first()?->message());
    }

    public function testRemoveMethodReturnsTrueIfRemovable()
    {
        $itemCart = $this->createItemCart(removable: true);
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product'));

        $this->assertTrue($itemCart->remove(cart: $cart, item: $cart->addedItems()->get(key: 'product-1')));
        $this->assertNull($cart->messages()->first());
    }

    public function testRemoveMethodReturnsFalseWithMessageIfNotRemovable()
    {
        $itemCart = $this->createItemCart(removable: false);
        $cart = $this->createCart(itemCart: $itemCart)->withAddedItem(item: new Item(id: '1', cart: 'product'));

        $this->assertFalse($itemCart->remove(cart: $cart, item: $cart->addedItems()->get(key: 'product-1')));
        $this->assertSame('notice', $cart->messages()->first()?->level());
        $this->assertSame(':title cannot be removed from your cart.', $cart->messages()->first()?->message());
        $this->assertSame([':title' => 'Pen'], $cart->messages()->first()?->parameters());
    }
}