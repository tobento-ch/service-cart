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

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributeInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Support\HtmlString;

class ItemAttributeTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red');

        $this->assertInstanceOf(ItemAttributeInterface::class, $attribute);
        $this->assertInstanceOf(JsonSerializable::class, $attribute);
    }

    public function testConstructorWithAllParameters()
    {
        $priceFactory = Factory::createPriceFactory();
        $price = $priceFactory->createPrice(gross: '0.50');
        $total = $priceFactory->createPrice(gross: '1.00');
        $image = new HtmlString('<img src="/images/red.jpg" alt="Red">');

        $attribute = new ItemAttribute(
            type: 'option',
            key: 'color',
            value: 'red',
            name: 'Color',
            displayValue: 'Red',
            public: true,
            priority: 10,
            storable: false,
            price: $price,
            total: $total,
            image: $image,
            meta: ['display' => 'badge'],
        );

        $this->assertSame('option', $attribute->type());
        $this->assertSame('color', $attribute->key());
        $this->assertSame('red', $attribute->value());
        $this->assertSame('Color', $attribute->name());
        $this->assertSame('Red', $attribute->displayValue());
        $this->assertTrue($attribute->public());
        $this->assertSame(10, $attribute->priority());
        $this->assertFalse($attribute->storable());
        $this->assertSame($price, $attribute->price());
        $this->assertSame($total, $attribute->total());
        $this->assertSame($image, $attribute->image());
        $this->assertSame(['display' => 'badge'], $attribute->meta()->all());
    }

    public function testDefaultValues()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red');

        $this->assertSame('', $attribute->name());
        $this->assertSame('', $attribute->displayValue());
        $this->assertFalse($attribute->public());
        $this->assertSame(0, $attribute->priority());
        $this->assertTrue($attribute->storable());
        $this->assertNull($attribute->price());
        $this->assertNull($attribute->total());
        $this->assertNull($attribute->image());
        $this->assertSame([], $attribute->meta()->all());
    }

    public function testConstructorWithIntKey()
    {
        // e.g. the id of a product attribute, 0 is a valid key:
        $this->assertSame(4, new ItemAttribute(type: 'option', key: 4, value: 67)->key());
        $this->assertSame(0, new ItemAttribute(type: 'option', key: 0, value: 67)->key());
    }

    public function testConstructorKeepsStringKey()
    {
        // a numeric string, e.g. posted by a form, is not changed to an int:
        $this->assertSame('4', new ItemAttribute(type: 'option', key: '4', value: 67)->key());
    }

    public function testConstructorWithKeyContainingDot()
    {
        // e.g. an input posted as attributes[input][card.text]:
        $this->assertSame('card.text', new ItemAttribute(type: 'input', key: 'card.text', value: 'Happy birthday')->key());
    }

    public function testConstructorWithStorableValues()
    {
        $this->assertNull(new ItemAttribute(type: 'input', key: 'text', value: null)->value());
        $this->assertSame(1.5, new ItemAttribute(type: 'input', key: 'amount', value: 1.5)->value());
        $this->assertFalse(new ItemAttribute(type: 'input', key: 'gift', value: false)->value());
        $this->assertSame('0', new ItemAttribute(type: 'input', key: 'text', value: '0')->value());
        $this->assertSame(
            ['line1' => 'Happy', 'line2' => ['birthday', null]],
            new ItemAttribute(type: 'input', key: 'text', value: ['line1' => 'Happy', 'line2' => ['birthday', null]])->value(),
        );
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfTypeIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute type must not be empty');

        new ItemAttribute(type: ' ', key: 'color', value: 'red');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfTypeContainsDot()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute type must not contain a dot');

        new ItemAttribute(type: 'input.card', key: 'text', value: 'Happy birthday');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute key must not be empty');

        new ItemAttribute(type: 'option', key: ' ', value: 'red');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfValueIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute [option.color] must be a scalar, null or an array of those');

        new ItemAttribute(type: 'option', key: 'color', value: new stdClass());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfNestedValueIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute [input.text.lines.1] must be a scalar, null or an array of those');

        new ItemAttribute(type: 'input', key: 'text', value: ['lines' => ['Happy', new stdClass()]]);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfMetaIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute [option.color.meta.image] must be a scalar, null or an array of those');

        new ItemAttribute(type: 'option', key: 'color', value: 'red', meta: ['image' => new stdClass()]);
    }

    public function testWithNameMethodReturnsNewInstance()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', name: 'Color');

        $newAttribute = $attribute->withName(name: 'Colour');

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertSame('Color', $attribute->name());
        $this->assertSame('Colour', $newAttribute->name());
    }

    public function testWithDisplayValueMethodReturnsNewInstance()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', displayValue: 'Red');

        $newAttribute = $attribute->withDisplayValue(displayValue: 'Dark red');

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertSame('Red', $attribute->displayValue());
        $this->assertSame('Dark red', $newAttribute->displayValue());
    }

    public function testWithPublicMethodReturnsNewInstance()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', public: false);

        $newAttribute = $attribute->withPublic(public: true);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertFalse($attribute->public());
        $this->assertTrue($newAttribute->public());
        $this->assertFalse($newAttribute->withPublic(public: false)->public());
    }

    public function testWithPublicMethodDefaultsToTrue()
    {
        $this->assertTrue(new ItemAttribute(type: 'option', key: 'color', value: 'red', public: false)->withPublic()->public());
    }

    public function testWithStorableMethodReturnsNewInstance()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', storable: true);

        $newAttribute = $attribute->withStorable(storable: false);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertTrue($attribute->storable());
        $this->assertFalse($newAttribute->storable());
    }

    public function testWithStorableMethodDefaultsToTrue()
    {
        $this->assertTrue(new ItemAttribute(type: 'option', key: 'color', value: 'red', storable: false)->withStorable()->storable());
    }

    public function testWithPriorityMethodReturnsNewInstance()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', priority: 10);

        $newAttribute = $attribute->withPriority(priority: -5);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertSame(10, $attribute->priority());
        $this->assertSame(-5, $newAttribute->priority());
    }

    public function testWithPriceMethodReturnsNewInstance()
    {
        $price = Factory::createPriceFactory()->createPrice(gross: '0.50');
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', price: null);

        $newAttribute = $attribute->withPrice(price: $price);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertNull($attribute->price());
        $this->assertSame($price, $newAttribute->price());
        $this->assertNull($newAttribute->withPrice(price: null)->price());
    }

    public function testWithTotalMethodReturnsNewInstance()
    {
        // e.g. a negative total for a discount:
        $total = Factory::createPriceFactory()->createPrice(gross: '-1.00');
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', total: null);

        $newAttribute = $attribute->withTotal(total: $total);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertNull($attribute->total());
        $this->assertSame($total, $newAttribute->total());
        $this->assertNull($newAttribute->withTotal(total: null)->total());
    }

    public function testWithImageMethodReturnsNewInstance()
    {
        $image = new HtmlString('<img src="/images/red.jpg" alt="Red">');
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', image: null);

        $newAttribute = $attribute->withImage(image: $image);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertNull($attribute->image());
        $this->assertSame($image, $newAttribute->image());
        $this->assertNull($newAttribute->withImage(image: null)->image());
    }

    public function testMetaMethod()
    {
        $attribute = new ItemAttribute(type: 'promotion', key: 'gift', value: 'free', meta: ['display' => 'badge', 'color' => 'success']);

        $this->assertInstanceOf(TypedDataInterface::class, $attribute->meta());
        $this->assertSame('badge', $attribute->meta()->string(key: 'display'));
        $this->assertSame('', $attribute->meta()->string(key: 'missing'));
    }

    public function testWithMetaMethodReturnsNewInstanceReplacingMeta()
    {
        $attribute = new ItemAttribute(type: 'promotion', key: 'gift', value: 'free', meta: ['display' => 'badge', 'color' => 'success']);

        $newAttribute = $attribute->withMeta(meta: ['display' => 'text']);

        $this->assertNotSame($attribute, $newAttribute);
        $this->assertSame(['display' => 'badge', 'color' => 'success'], $attribute->meta()->all());
        $this->assertSame(['display' => 'text'], $newAttribute->meta()->all());
        $this->assertSame([], $newAttribute->withMeta(meta: [])->meta()->all());
    }

    public function testWithMetaMethodThrowsInvalidArgumentExceptionIfMetaIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item attribute [option.color.meta.image] must be a scalar, null or an array of those');

        new ItemAttribute(type: 'option', key: 'color', value: 'red')->withMeta(meta: ['image' => new stdClass()]);
    }

    public function testToArrayMethod()
    {
        $priceFactory = Factory::createPriceFactory();

        $attribute = new ItemAttribute(
            type: 'option',
            key: 'color',
            value: 'red',
            name: 'Color',
            displayValue: 'Red',
            public: true,
            priority: 10,
            storable: true,
            price: $priceFactory->createPrice(gross: '0.50'),
            total: $priceFactory->createPrice(gross: '1.00'),
            image: new HtmlString('<img src="/images/red.jpg" alt="Red">'),
            meta: ['display' => 'badge'],
        );

        $this->assertSame(
            [
                'type' => 'option',
                'key' => 'color',
                'value' => 'red',
                'name' => 'Color',
                'display_value' => 'Red',
                'public' => true,
                'priority' => 10,
                'storable' => true,
                'price' => $priceFactory->createPrice(gross: '0.50')->toArray(),
                'total' => $priceFactory->createPrice(gross: '1.00')->toArray(),
                'meta' => ['display' => 'badge'],
            ],
            $attribute->toArray(),
        );
    }

    public function testToArrayMethodWithoutPricesAndImage()
    {
        $array = new ItemAttribute(type: 'option', key: 'color', value: 'red')->toArray();

        $this->assertNull($array['price']);
        $this->assertNull($array['total']);

        // the image is not stored:
        $this->assertArrayNotHasKey('image', $array);
    }

    public function testJsonSerializeMethod()
    {
        $attribute = new ItemAttribute(type: 'option', key: 'color', value: 'red', meta: ['display' => 'badge']);

        $this->assertSame($attribute->toArray(), $attribute->jsonSerialize());
        $this->assertSame(json_encode($attribute->toArray()), json_encode($attribute));
    }
}