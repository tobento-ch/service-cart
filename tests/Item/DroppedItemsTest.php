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
use Tobento\Service\Cart\Item\DroppedItems;
use Tobento\Service\Cart\Item\DroppedItemsInterface;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Message\MessageInterface;
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;

class DroppedItemsTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $droppedItems = new DroppedItems();

        $this->assertInstanceOf(DroppedItemsInterface::class, $droppedItems);
        $this->assertInstanceOf(Countable::class, $droppedItems);
        $this->assertInstanceOf(IteratorAggregate::class, $droppedItems);
    }

    public function testConstructorKeysItemsByTheirKey()
    {
        $pen = new Item(id: '1', cart: 'product');
        $ink = new Item(id: '2', cart: 'product');

        $droppedItems = new DroppedItems($pen, $ink);

        $this->assertSame(['product-1' => $pen, 'product-2' => $ink], $droppedItems->all());
    }

    public function testConstructorReplacesItemWithSameKey()
    {
        $pen = new Item(id: '1', cart: 'product', quantity: 1);
        $otherPen = new Item(id: '1', cart: 'product', quantity: 3);

        $this->assertSame(['product-1' => $otherPen], new DroppedItems($pen, $otherPen)->all());
    }

    public function testDefaultValues()
    {
        $droppedItems = new DroppedItems();

        $this->assertSame([], $droppedItems->all());
        $this->assertSame(0, $droppedItems->count());
        $this->assertInstanceOf(MessagesInterface::class, $droppedItems->messages());
        $this->assertSame([], $droppedItems->messages()->all());
    }

    public function testWithItemMethodReturnsNewInstance()
    {
        $droppedItems = new DroppedItems();
        $pen = new Item(id: '1', cart: 'product');

        $newDroppedItems = $droppedItems->withItem(item: $pen);

        $this->assertNotSame($droppedItems, $newDroppedItems);
        $this->assertSame([], $droppedItems->all());
        $this->assertSame(['product-1' => $pen], $newDroppedItems->all());
    }

    public function testWithItemMethodReplacesItemWithSameKey()
    {
        $otherPen = new Item(id: '1', cart: 'product', quantity: 3);

        $droppedItems = new DroppedItems(new Item(id: '1', cart: 'product', quantity: 1))->withItem(item: $otherPen);

        $this->assertSame(['product-1' => $otherPen], $droppedItems->all());
    }

    public function testWithItemMethodAddsMessages()
    {
        $messages = new Messages();
        $messages->add(level: 'notice', message: ':title is no longer available.', parameters: [':title' => 'Pen']);

        $droppedItems = new DroppedItems()->withItem(item: new Item(id: '1', cart: 'product'), messages: $messages);

        $this->assertSame(1, count($droppedItems->messages()->all()));
        $this->assertSame(':title is no longer available.', $droppedItems->messages()->first()?->message());
        $this->assertSame([':title' => 'Pen'], $droppedItems->messages()->first()?->parameters());
    }

    public function testWithItemMethodKeepsMessagesOfItemsBefore()
    {
        $penMessages = new Messages();
        $penMessages->add(level: 'notice', message: 'Pen is no longer available.');
        $inkMessages = new Messages();
        $inkMessages->add(level: 'notice', message: 'Ink is no longer available.');

        $droppedItems = new DroppedItems()
            ->withItem(item: new Item(id: '1', cart: 'product'), messages: $penMessages)
            ->withItem(item: new Item(id: '2', cart: 'product'), messages: $inkMessages)
            ->withItem(item: new Item(id: '3', cart: 'product'));

        $this->assertSame(
            ['Pen is no longer available.', 'Ink is no longer available.'],
            array_map(fn (MessageInterface $message): string => $message->message(), array_values($droppedItems->messages()->all())),
        );
    }

    public function testWithItemMethodDoesNotChangeMessagesOfOriginal()
    {
        $penMessages = new Messages();
        $penMessages->add(level: 'notice', message: 'Pen is no longer available.');
        $inkMessages = new Messages();
        $inkMessages->add(level: 'notice', message: 'Ink is no longer available.');

        $droppedItems = new DroppedItems()->withItem(item: new Item(id: '1', cart: 'product'), messages: $penMessages);
        $droppedItems->withItem(item: new Item(id: '2', cart: 'product'), messages: $inkMessages);

        $this->assertSame(1, count($droppedItems->messages()->all()));
        $this->assertSame(1, count($penMessages->all()));
    }

    public function testHasMethod()
    {
        $droppedItems = new DroppedItems(new Item(id: '1', cart: 'product'));

        $this->assertTrue($droppedItems->has(key: 'product-1'));
        $this->assertFalse($droppedItems->has(key: 'product-2'));

        // the key, not the id:
        $this->assertFalse($droppedItems->has(key: '1'));
    }

    public function testGetMethod()
    {
        $pen = new Item(id: '1', cart: 'product');
        $droppedItems = new DroppedItems($pen);

        $this->assertSame($pen, $droppedItems->get(key: 'product-1'));
        $this->assertNull($droppedItems->get(key: 'product-2'));
    }

    public function testAllMethod()
    {
        $pen = new Item(id: '1', cart: 'product');
        $ink = new Item(id: '2', cart: 'product');

        $this->assertSame(['product-1' => $pen, 'product-2' => $ink], new DroppedItems($pen, $ink)->all());
    }

    public function testMessagesMethodReturnsEmptyMessagesIfNone()
    {
        $droppedItems = new DroppedItems(new Item(id: '1', cart: 'product'));

        $this->assertInstanceOf(MessagesInterface::class, $droppedItems->messages());
        $this->assertSame([], $droppedItems->messages()->all());
    }

    public function testCountMethod()
    {
        $this->assertSame(0, new DroppedItems()->count());
        $this->assertSame(2, new DroppedItems(new Item(id: '1', cart: 'product'), new Item(id: '2', cart: 'product'))->count());
        $this->assertSame(1, count(new DroppedItems(new Item(id: '1', cart: 'product'))));
    }

    public function testGetIteratorMethod()
    {
        $pen = new Item(id: '1', cart: 'product');
        $ink = new Item(id: '2', cart: 'product');

        $iteratedItems = [];

        foreach (new DroppedItems($pen, $ink) as $key => $item) {
            $iteratedItems[$key] = $item;
        }

        $this->assertSame(['product-1' => $pen, 'product-2' => $ink], $iteratedItems);
    }
}