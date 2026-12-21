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
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Item\ItemAttributesInterface;
use Tobento\Service\Cart\Item\ItemInterface;

class ItemTest extends TestCase
{
    public function testThatImplementsItemInterface()
    {
        $this->assertInstanceOf(ItemInterface::class, new Item(id: '1', cart: 'product'));
    }

    public function testConstructorWithAllParameters()
    {
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'));

        $item = new Item(id: '1', cart: 'product', quantity: 3, attributes: $attributes, key: 'gift-1');

        $this->assertSame('1', $item->id());
        $this->assertSame('product', $item->cart());
        $this->assertSame(3, $item->quantity());
        $this->assertSame($attributes, $item->attributes());
        $this->assertSame('gift-1', $item->key());
    }

    public function testDefaultValues()
    {
        $item = new Item(id: '1', cart: 'product');

        $this->assertSame(1, $item->quantity());
        $this->assertInstanceOf(ItemAttributesInterface::class, $item->attributes());
        $this->assertTrue($item->attributes()->empty());
        $this->assertSame('product-1', $item->key());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfIdIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item id must not be empty');

        new Item(id: '', cart: 'product');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfIdIsWhitespaceOnly()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item id must not be empty');

        new Item(id: ' ', cart: 'product');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfCartIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item cart must not be empty');

        new Item(id: '1', cart: ' ');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfQuantityIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item quantity must be at least 1');

        new Item(id: '1', cart: 'product', quantity: 0);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfQuantityIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item quantity must be at least 1');

        new Item(id: '1', cart: 'product', quantity: -1);
    }

    public function testKeyMethodReturnsCartAndIdWithoutAttributes()
    {
        $this->assertSame('product-1', new Item(id: '1', cart: 'product')->key());
        $this->assertSame('licence-1', new Item(id: '1', cart: 'licence')->key());
    }

    public function testKeyMethodAddsHashOfStorableAttributes()
    {
        $item = new Item(
            id: '1',
            cart: 'product',
            attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')),
        );

        $this->assertSame('product-1.a-a8838f4c', $item->key());
    }

    public function testKeyMethodIsTheSameForAttributesInOtherOrder()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $size = new ItemAttribute(type: 'option', key: 'size', value: 'M');
        $text = new ItemAttribute(type: 'input', key: 'text', value: ['line1' => 'Happy', 'line2' => 'birthday']);
        $textInOtherOrder = new ItemAttribute(type: 'input', key: 'text', value: ['line2' => 'birthday', 'line1' => 'Happy']);

        $item = new Item(id: '1', cart: 'product', attributes: new ItemAttributes($color, $size, $text));
        $sameItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes($textInOtherOrder, $size, $color));

        $this->assertSame($item->key(), $sameItem->key());
    }

    public function testKeyMethodDiffersForOtherAttributeValues()
    {
        $redItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')));
        $blueItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'blue')));

        $this->assertNotSame($redItem->key(), $blueItem->key());

        // case-sensitive, 'Red' is another value:
        $capitalRedItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'Red')));

        $this->assertNotSame($redItem->key(), $capitalRedItem->key());
    }

    public function testKeyMethodIsTheSameForIntAndStringAttributeKey()
    {
        // e.g. posted as '4' by a form and loaded as 4 from storage:
        $intKeyItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 4, value: 67)));
        $stringKeyItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: '4', value: 67)));

        $this->assertSame($intKeyItem->key(), $stringKeyItem->key());
    }

    public function testKeyMethodDiffersForIntAndStringAttributeValue()
    {
        // the value as it is: an item cart changing '67' to 67 would give another key, so another item:
        $intValueItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 4, value: 67)));
        $stringValueItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 4, value: '67')));

        $this->assertNotSame($intValueItem->key(), $stringValueItem->key());
    }

    public function testKeyMethodIgnoresAttributesNotStorable()
    {
        $item = new Item(
            id: '1',
            cart: 'product',
            attributes: new ItemAttributes(new ItemAttribute(type: 'data', key: 'source', value: 'newsletter', storable: false)),
        );

        $this->assertSame('product-1', $item->key());
    }

    public function testKeyMethodIgnoresDisplayValuesOfAttributes()
    {
        $item = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(
            new ItemAttribute(type: 'option', key: 'color', value: 'red', name: 'Color', displayValue: 'Red'),
        ));
        $sameItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes(
            new ItemAttribute(type: 'option', key: 'color', value: 'red', name: 'Farbe', displayValue: 'Rot'),
        ));

        $this->assertSame($item->key(), $sameItem->key());
    }

    public function testKeyMethodReturnsKeyIfSet()
    {
        $item = new Item(
            id: '1',
            cart: 'product',
            attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')),
            key: 'gift-1',
        );

        $this->assertSame('gift-1', $item->key());
    }

    public function testWithKeyMethodReturnsNewInstance()
    {
        $item = new Item(id: '1', cart: 'product');

        $newItem = $item->withKey(key: 'gift-1');

        $this->assertNotSame($item, $newItem);
        $this->assertSame('product-1', $item->key());
        $this->assertSame('gift-1', $newItem->key());
    }

    public function testWithKeyMethodThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item key must not be empty');

        new Item(id: '1', cart: 'product')->withKey(key: ' ');
    }

    public function testWithQuantityMethodReturnsNewInstance()
    {
        $item = new Item(id: '1', cart: 'product', quantity: 1);

        $newItem = $item->withQuantity(quantity: 5);

        $this->assertNotSame($item, $newItem);
        $this->assertSame(1, $item->quantity());
        $this->assertSame(5, $newItem->quantity());
    }

    public function testWithQuantityMethodThrowsInvalidArgumentExceptionIfQuantityIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item quantity must be at least 1');

        new Item(id: '1', cart: 'product')->withQuantity(quantity: 0);
    }

    public function testWithAttributesMethodReturnsNewInstance()
    {
        $item = new Item(id: '1', cart: 'product');
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'));

        $newItem = $item->withAttributes(attributes: $attributes);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->attributes()->empty());
        $this->assertSame($attributes, $newItem->attributes());

        // the key changes with the attributes:
        $this->assertSame('product-1', $item->key());
        $this->assertSame('product-1.a-a8838f4c', $newItem->key());
    }

    public function testToArrayMethod()
    {
        $item = new Item(id: '1', cart: 'product', quantity: 2, attributes: new ItemAttributes(
            new ItemAttribute(type: 'option', key: 'color', value: 'red'),
            new ItemAttribute(type: 'data', key: 'source', value: 'newsletter', storable: false),
        ));

        $array = $item->toArray();

        $this->assertSame(['id', 'cart', 'quantity', 'attributes'], array_keys($array));
        $this->assertSame('1', $array['id']);
        $this->assertSame('product', $array['cart']);
        $this->assertSame(2, $array['quantity']);

        // the storable attributes only:
        $this->assertSame(1, count($array['attributes']));
        $this->assertSame('color', $array['attributes'][0]['key']);
    }

    public function testToArrayMethodDoesNotContainKey()
    {
        // the key is built again when loading, a set key is not stored:
        $this->assertArrayNotHasKey('key', new Item(id: '1', cart: 'product', key: 'gift-1')->toArray());
    }
}