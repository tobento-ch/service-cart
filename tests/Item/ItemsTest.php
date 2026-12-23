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

use Countable;
use IteratorAggregate;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Item\Items;
use Tobento\Service\Cart\Item\ItemsInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Money\Price\LinePricesInterface;

class ItemsTest extends TestCase
{
    protected function createItem(string $id, string $total = '4.50', bool $orderable = true): ResolvedItemInterface
    {
        $price = Factory::createPriceFactory()->createPrice(gross: $total);

        return new ResolvedItem(
            id: $id,
            cart: 'product',
            title: 'Pen',
            price: $price,
            total: $price,
            key: 'product-'.$id,
            orderable: $orderable,
        );
    }

    /**
     * Returns the items 'product-1', 'product-2' and 'product-3', added in this order.
     */
    protected function createItems(): Items
    {
        return new Items(
            $this->createItem(id: '1', total: '4.50'),
            $this->createItem(id: '2', total: '2.00'),
            $this->createItem(id: '3', total: '10.00'),
        );
    }

    public function testThatImplementsInterfaces()
    {
        $items = new Items();

        $this->assertInstanceOf(ItemsInterface::class, $items);
        $this->assertInstanceOf(IteratorAggregate::class, $items);
        $this->assertInstanceOf(Countable::class, $items);
    }

    public function testConstructorWithItems()
    {
        $item = $this->createItem(id: '1');
        $items = new Items($item);

        $this->assertSame(['product-1' => $item], $items->all());
    }

    public function testConstructorWithoutItems()
    {
        $this->assertSame([], new Items()->all());
    }

    public function testConstructorWithSameKeyKeepsLast()
    {
        $item = $this->createItem(id: '1', total: '4.50');
        $sameKeyItem = $this->createItem(id: '1', total: '9.00');
        $items = new Items($item, $sameKeyItem);

        $this->assertSame(['product-1' => $sameKeyItem], $items->all());
    }

    public function testWithItemMethodAddsItem()
    {
        $item = $this->createItem(id: '4');
        $newItems = $this->createItems()->withItem(item: $item);

        $this->assertSame(['product-1', 'product-2', 'product-3', 'product-4'], array_keys($newItems->all()));
        $this->assertSame($item, $newItems->get(key: 'product-4'));
    }

    public function testWithItemMethodReturnsNewInstance()
    {
        $items = $this->createItems();
        $newItems = $items->withItem(item: $this->createItem(id: '4'));

        $this->assertNotSame($items, $newItems);
        $this->assertFalse($items->has(key: 'product-4'));
    }

    public function testWithItemMethodReplacesItemWithSameKey()
    {
        $item = $this->createItem(id: '2', total: '6.00');
        $newItems = $this->createItems()->withItem(item: $item);

        $this->assertSame($item, $newItems->get(key: 'product-2'));
        // replaced at its position, e.g. a quantity changed:
        $this->assertSame(['product-1', 'product-2', 'product-3'], array_keys($newItems->all()));
    }

    public function testWithoutMethodRemovesItem()
    {
        $newItems = $this->createItems()->without(key: 'product-2');

        $this->assertSame(['product-1', 'product-3'], array_keys($newItems->all()));
    }

    public function testWithoutMethodReturnsNewInstance()
    {
        $items = $this->createItems();
        $newItems = $items->without(key: 'product-2');

        $this->assertNotSame($items, $newItems);
        $this->assertTrue($items->has(key: 'product-2'));
    }

    public function testWithoutMethodWithUnknownKey()
    {
        $newItems = $this->createItems()->without(key: 'product-4');

        $this->assertSame(['product-1', 'product-2', 'product-3'], array_keys($newItems->all()));
    }

    public function testHasMethodReturnsTrue()
    {
        $this->assertTrue($this->createItems()->has(key: 'product-1'));
    }

    public function testHasMethodReturnsFalse()
    {
        $items = $this->createItems();

        $this->assertFalse($items->has(key: 'product-4'));
        // near misses, the key is not the id and case-sensitive:
        $this->assertFalse($items->has(key: '1'));
        $this->assertFalse($items->has(key: 'Product-1'));
        $this->assertFalse(new Items()->has(key: 'product-1'));
    }

    public function testGetMethodReturnsItem()
    {
        $item = $this->createItem(id: '1');

        $this->assertSame($item, new Items($item)->get(key: 'product-1'));
    }

    public function testGetMethodReturnsNullIfNotExists()
    {
        $items = $this->createItems();

        $this->assertNull($items->get(key: 'product-4'));
        // near miss, the key is not the id:
        $this->assertNull($items->get(key: '1'));
    }

    public function testAllMethod()
    {
        $item = $this->createItem(id: '1');
        $otherItem = $this->createItem(id: '2');

        $this->assertSame(['product-1' => $item, 'product-2' => $otherItem], new Items($item, $otherItem)->all());
    }

    public function testLatestMethodReturnsNewestFirst()
    {
        $this->assertSame(['product-3', 'product-2'], array_keys($this->createItems()->latest(number: 2)->all()));
    }

    public function testLatestMethodWithNumberAboveCount()
    {
        $this->assertSame(['product-3', 'product-2', 'product-1'], array_keys($this->createItems()->latest(number: 10)->all()));
    }

    public function testLatestMethodWithNumberBelowOne()
    {
        $items = $this->createItems();

        $this->assertSame([], $items->latest(number: 0)->all());
        $this->assertSame([], $items->latest(number: -1)->all());
        // near miss, one:
        $this->assertSame(['product-3'], array_keys($items->latest(number: 1)->all()));
    }

    public function testLatestMethodWithReplacedItem()
    {
        // a replaced item keeps its position, so it is not the latest:
        $items = $this->createItems()->withItem(item: $this->createItem(id: '1', total: '9.00'));

        $this->assertSame(['product-3'], array_keys($items->latest(number: 1)->all()));
    }

    public function testLatestMethodReturnsNewInstance()
    {
        $items = $this->createItems();
        $newItems = $items->latest(number: 1);

        $this->assertNotSame($items, $newItems);
        $this->assertSame(3, $items->count());
    }

    public function testOrderableMethodReturnsTrue()
    {
        $this->assertTrue($this->createItems()->orderable());
    }

    public function testOrderableMethodReturnsFalseIfOneIsNotOrderable()
    {
        $items = $this->createItems()->withItem(item: $this->createItem(id: '4', orderable: false));

        $this->assertFalse($items->orderable());
    }

    public function testOrderableMethodReturnsFalseIfEmpty()
    {
        // nothing to order:
        $this->assertFalse(new Items()->orderable());
    }

    public function testTotalsMethod()
    {
        // keyed by the item key:
        $linePrices = $this->createItems()->totals();

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertSame(['product-1', 'product-2', 'product-3'], array_keys($linePrices->all()));
        $this->assertSame('4.50', $linePrices->get('product-1')?->gross()->value());
        $this->assertSame('2.00', $linePrices->get('product-2')?->gross()->value());
        $this->assertSame('10.00', $linePrices->get('product-3')?->gross()->value());
    }

    public function testTotalsMethodIfEmpty()
    {
        $this->assertSame(0, new Items()->totals()->count());
    }

    public function testToArrayMethod()
    {
        $item = $this->createItem(id: '1');
        $otherItem = $this->createItem(id: '2');

        // a list of the stored data:
        $this->assertSame([$item->toArray(), $otherItem->toArray()], new Items($item, $otherItem)->toArray());
    }

    public function testToArrayMethodIfEmpty()
    {
        $this->assertSame([], new Items()->toArray());
    }

    public function testCountMethod()
    {
        $this->assertSame(3, $this->createItems()->count());
        $this->assertSame(3, count($this->createItems()));
        $this->assertSame(0, new Items()->count());
    }

    public function testIteratingItems()
    {
        $keys = [];

        foreach ($this->createItems() as $key => $item) {
            $this->assertInstanceOf(ResolvedItemInterface::class, $item);
            $keys[] = $key;
        }

        $this->assertSame(['product-1', 'product-2', 'product-3'], $keys);
    }
}