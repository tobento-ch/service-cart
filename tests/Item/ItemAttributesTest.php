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
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributeInterface;
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Item\ItemAttributesInterface;

class ItemAttributesTest extends TestCase
{
    protected function createAttributes(): ItemAttributes
    {
        return new ItemAttributes(
            new ItemAttribute(type: 'option', key: 'color', value: 'red', name: 'Color', public: true, priority: 10),
            new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday', name: 'Card text', public: true, priority: 20),
            new ItemAttribute(type: 'data', key: 'source', value: 'newsletter', storable: false),
        );
    }

    public function testThatImplementsInterfaces()
    {
        $attributes = new ItemAttributes();

        $this->assertInstanceOf(ItemAttributesInterface::class, $attributes);
        $this->assertInstanceOf(Countable::class, $attributes);
        $this->assertInstanceOf(IteratorAggregate::class, $attributes);
        $this->assertInstanceOf(JsonSerializable::class, $attributes);
    }

    public function testConstructorKeysAttributesByTypeAndKey()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $size = new ItemAttribute(type: 'option', key: 4, value: 67);

        $this->assertSame(['option.color' => $color, 'option.4' => $size], new ItemAttributes($color, $size)->all());
    }

    public function testConstructorReplacesAttributeWithSameTypeAndKey()
    {
        $blue = new ItemAttribute(type: 'option', key: 'color', value: 'blue');

        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'), $blue);

        $this->assertSame(['option.color' => $blue], $attributes->all());
    }

    public function testDefaultValues()
    {
        $attributes = new ItemAttributes();

        $this->assertTrue($attributes->empty());
        $this->assertSame([], $attributes->all());
        $this->assertSame(0, $attributes->count());
    }

    public function testGetMethod()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $attributes = new ItemAttributes($color);

        $this->assertSame($color, $attributes->get(type: 'option', key: 'color'));
        $this->assertNull($attributes->get(type: 'option', key: 'size'));

        // the same key of another type is another attribute:
        $this->assertNull($attributes->get(type: 'input', key: 'color'));

        // case-sensitive, 'Color' is another key:
        $this->assertNull($attributes->get(type: 'option', key: 'Color'));
    }

    public function testGetMethodIsTheSameForIntAndStringKey()
    {
        // e.g. posted as '4' by a form and loaded as 4 from storage:
        $size = new ItemAttribute(type: 'option', key: 4, value: 67);
        $attributes = new ItemAttributes($size);

        $this->assertSame($size, $attributes->get(type: 'option', key: 4));
        $this->assertSame($size, $attributes->get(type: 'option', key: '4'));
    }

    public function testHasMethod()
    {
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'));

        $this->assertTrue($attributes->has(type: 'option', key: 'color'));
        $this->assertFalse($attributes->has(type: 'option', key: 'size'));
        $this->assertFalse($attributes->has(type: 'input', key: 'color'));
        $this->assertFalse($attributes->has(type: 'Option', key: 'color'));
    }

    public function testHasMethodIsTheSameForIntAndStringKey()
    {
        $intKeyAttributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 4, value: 67));
        $stringKeyAttributes = new ItemAttributes(new ItemAttribute(type: 'option', key: '4', value: 67));

        $this->assertTrue($intKeyAttributes->has(type: 'option', key: '4'));
        $this->assertTrue($stringKeyAttributes->has(type: 'option', key: 4));
    }

    public function testWithMethodReturnsNewInstance()
    {
        $attributes = new ItemAttributes();
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');

        $newAttributes = $attributes->with($color);

        $this->assertNotSame($attributes, $newAttributes);
        $this->assertTrue($attributes->empty());
        $this->assertSame(['option.color' => $color], $newAttributes->all());
    }

    public function testWithMethodAddsSeveralAttributes()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $text = new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday');

        $this->assertSame(['option.color' => $color, 'input.text' => $text], new ItemAttributes()->with($color, $text)->all());
    }

    public function testWithMethodReplacesAttributeWithSameTypeAndKey()
    {
        $red = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $blue = new ItemAttribute(type: 'option', key: 'color', value: 'blue');
        $attributes = new ItemAttributes($red);

        $newAttributes = $attributes->with($blue);

        $this->assertSame($red, $attributes->get(type: 'option', key: 'color'));
        $this->assertSame($blue, $newAttributes->get(type: 'option', key: 'color'));
        $this->assertSame(1, $newAttributes->count());
    }

    public function testWithoutMethodReturnsNewInstance()
    {
        $attributes = $this->createAttributes();

        $newAttributes = $attributes->without(type: 'option', key: 'color');

        $this->assertNotSame($attributes, $newAttributes);
        $this->assertTrue($attributes->has(type: 'option', key: 'color'));
        $this->assertFalse($newAttributes->has(type: 'option', key: 'color'));
        $this->assertSame(2, $newAttributes->count());
    }

    public function testWithoutMethodIgnoresUnknownAttribute()
    {
        $this->assertSame(3, $this->createAttributes()->without(type: 'option', key: 'size')->count());
    }

    public function testWithoutMethodIsTheSameForIntAndStringKey()
    {
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 4, value: 67));

        $this->assertTrue($attributes->without(type: 'option', key: '4')->empty());
    }

    public function testFilterMethodReturnsNewInstance()
    {
        $attributes = $this->createAttributes();

        $newAttributes = $attributes->filter(callback: fn (ItemAttributeInterface $attribute): bool => $attribute->priority() > 10);

        $this->assertNotSame($attributes, $newAttributes);
        $this->assertSame(3, $attributes->count());
        $this->assertSame(['input.text'], array_keys($newAttributes->all()));
    }

    public function testFilterTypeMethod()
    {
        $attributes = $this->createAttributes();

        $this->assertSame(['option.color'], array_keys($attributes->filterType('option')->all()));
        $this->assertSame(['option.color', 'input.text'], array_keys($attributes->filterType('option', 'input')->all()));
        $this->assertTrue($attributes->filterType('unknown')->empty());
        $this->assertTrue($attributes->filterType()->empty());

        // case-sensitive:
        $this->assertTrue($attributes->filterType('Option')->empty());
    }

    public function testFilterPublicMethod()
    {
        $attributes = $this->createAttributes();

        $this->assertSame(['option.color', 'input.text'], array_keys($attributes->filterPublic(public: true)->all()));
        $this->assertSame(['data.source'], array_keys($attributes->filterPublic(public: false)->all()));
    }

    public function testFilterPublicMethodDefaultsToPublic()
    {
        $this->assertSame(['option.color', 'input.text'], array_keys($this->createAttributes()->filterPublic()->all()));
    }

    public function testFilterStorableMethod()
    {
        $attributes = $this->createAttributes();

        $this->assertSame(['option.color', 'input.text'], array_keys($attributes->filterStorable(storable: true)->all()));
        $this->assertSame(['data.source'], array_keys($attributes->filterStorable(storable: false)->all()));
    }

    public function testFilterStorableMethodDefaultsToStorable()
    {
        $this->assertSame(['option.color', 'input.text'], array_keys($this->createAttributes()->filterStorable()->all()));
    }

    public function testMapMethodReturnsNewInstance()
    {
        $attributes = $this->createAttributes();

        $newAttributes = $attributes->map(callback: fn (ItemAttributeInterface $attribute): ItemAttributeInterface => $attribute->withPublic(public: true));

        $this->assertNotSame($attributes, $newAttributes);
        $this->assertFalse($attributes->get(type: 'data', key: 'source')?->public());
        $this->assertTrue($newAttributes->get(type: 'data', key: 'source')?->public());
        $this->assertSame(['option.color', 'input.text', 'data.source'], array_keys($newAttributes->all()));
    }

    public function testMapMethodKeysByTypeAndKeyOfMappedAttributes()
    {
        $attributes = new ItemAttributes(new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday'));

        $newAttributes = $attributes->map(callback: fn (ItemAttributeInterface $attribute): ItemAttributeInterface => new ItemAttribute(
            type: 'option',
            key: $attribute->key(),
            value: $attribute->value(),
        ));

        $this->assertSame(['option.text'], array_keys($newAttributes->all()));
    }

    public function testSortMethodReturnsNewInstance()
    {
        $attributes = $this->createAttributes();

        $newAttributes = $attributes->sort(callback: fn (ItemAttributeInterface $a, ItemAttributeInterface $b): int => strcmp($a->name(), $b->name()));

        $this->assertNotSame($attributes, $newAttributes);
        $this->assertSame(['option.color', 'input.text', 'data.source'], array_keys($attributes->all()));

        // the keys are kept, 'data.source' has an empty name:
        $this->assertSame(['data.source', 'input.text', 'option.color'], array_keys($newAttributes->all()));
    }

    public function testSortByPriorityMethodSortsHighestFirst()
    {
        $this->assertSame(
            ['input.text', 'option.color', 'data.source'],
            array_keys($this->createAttributes()->sortByPriority()->all()),
        );
    }

    public function testSortByPriorityMethodKeepsOrderOfSamePriority()
    {
        $attributes = new ItemAttributes(
            new ItemAttribute(type: 'option', key: 'color', value: 'red', priority: 10),
            new ItemAttribute(type: 'option', key: 'size', value: 'M', priority: 10),
            new ItemAttribute(type: 'option', key: 'material', value: 'wood', priority: 10),
        );

        $this->assertSame(['option.color', 'option.size', 'option.material'], array_keys($attributes->sortByPriority()->all()));
    }

    public function testEmptyMethod()
    {
        $this->assertTrue(new ItemAttributes()->empty());
        $this->assertFalse($this->createAttributes()->empty());
    }

    public function testAllMethod()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $text = new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday');

        $this->assertSame(['option.color' => $color, 'input.text' => $text], new ItemAttributes($color, $text)->all());
    }

    public function testToArrayMethod()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $text = new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday');

        // a list, the attributes not stored filtered before by filterStorable():
        $this->assertSame([$color->toArray(), $text->toArray()], new ItemAttributes($color, $text)->toArray());
        $this->assertSame([], new ItemAttributes()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $attributes = $this->createAttributes();

        $this->assertSame($attributes->toArray(), $attributes->jsonSerialize());
        $this->assertSame(json_encode($attributes->toArray()), json_encode($attributes));
    }

    public function testCountMethod()
    {
        $this->assertSame(0, new ItemAttributes()->count());
        $this->assertSame(3, $this->createAttributes()->count());
        $this->assertSame(3, count($this->createAttributes()));
    }

    public function testGetIteratorMethod()
    {
        $color = new ItemAttribute(type: 'option', key: 'color', value: 'red');
        $text = new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday');

        $iteratedAttributes = [];

        foreach (new ItemAttributes($color, $text) as $key => $attribute) {
            $iteratedAttributes[$key] = $attribute;
        }

        $this->assertSame(['option.color' => $color, 'input.text' => $text], $iteratedAttributes);
    }
}