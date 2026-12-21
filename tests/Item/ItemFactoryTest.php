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
use stdClass;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Item\ItemFactoryInterface;
use Tobento\Service\Cart\Test\Factory;

class ItemFactoryTest extends TestCase
{
    protected function createItemFactory(): ItemFactory
    {
        return new ItemFactory(itemCarts: Factory::createItemCarts());
    }

    /**
     * An item factory keeping the message of the last invalid data, as an extended factory would log it.
     */
    protected function createLoggingItemFactory(): ItemFactory
    {
        return new class(Factory::createItemCarts()) extends ItemFactory {
            public string $message = '';

            protected function invalidData(array $data, InvalidArgumentException $exception): void
            {
                $this->message = $exception->getMessage();
            }
        };
    }

    /**
     * Returns the message of the invalid data.
     *
     * @param array<array-key, mixed> $data
     */
    protected function createMessage(array $data): string
    {
        $itemFactory = $this->createLoggingItemFactory();
        $this->assertNull($itemFactory->createItemFromArray(data: $data));

        return $itemFactory->message;
    }

    public function testThatImplementsItemFactoryInterface()
    {
        $this->assertInstanceOf(ItemFactoryInterface::class, $this->createItemFactory());
    }

    public function testCreateItemFromArrayMethodCreatesItem()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => 3]);

        $this->assertSame('1', $item?->id());
        $this->assertSame('product', $item?->cart());
        $this->assertSame(3, $item?->quantity());
        $this->assertTrue($item?->attributes()->empty());
    }

    public function testCreateItemFromArrayMethodWithDefaultQuantity()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertSame(1, $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product'])?->quantity());
        // null counts as missing:
        $this->assertSame(1, $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => null])?->quantity());
    }

    public function testCreateItemFromArrayMethodWithIntId()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: ['id' => 5, 'cart' => 'product']);

        $this->assertSame('5', $item?->id());
    }

    public function testCreateItemFromArrayMethodTrimsId()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: ['id' => ' 1 ', 'cart' => 'product']);

        $this->assertSame('1', $item?->id());
    }

    public function testCreateItemFromArrayMethodWithIdOfMaxLength()
    {
        $id = str_repeat('a', 191);
        $item = $this->createItemFactory()->createItemFromArray(data: ['id' => $id, 'cart' => 'product']);

        $this->assertSame($id, $item?->id());
    }

    public function testCreateItemFromArrayMethodReturnsNullIfIdIsInvalid()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertNull($itemFactory->createItemFromArray(data: ['cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => null, 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '', 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '  ', 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => 0, 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => -1, 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => 1.5, 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => true, 'cart' => 'product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => ['1'], 'cart' => 'product']));
        // near miss, one over the max length:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => str_repeat('a', 192), 'cart' => 'product']));
    }

    public function testCreateItemFromArrayMethodReturnsNullIfCartIsInvalid()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => '']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => '  ']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 1]));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => ['product']]));
        // the item cart does not exist:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'licence']));
        // near misses, the key is case-sensitive and not trimmed:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'Product']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => ' product']));
    }

    public function testCreateItemFromArrayMethodWithQuantityFromForm()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertSame(3, $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '3'])?->quantity());
        // whitespace and a plus sign are accepted by FILTER_VALIDATE_INT:
        $this->assertSame(3, $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => ' 3 '])?->quantity());
        $this->assertSame(3, $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '+3'])?->quantity());
    }

    public function testCreateItemFromArrayMethodReturnsNullIfQuantityIsInvalid()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => -1]));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '-1']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => 1.5]));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '1.5']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => 'abc']));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => true]));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => [3]]));
        // leading zeros are rejected by FILTER_VALIDATE_INT:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '03']));
        // near misses, one below the min:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => 0]));
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'quantity' => '0']));
    }

    public function testCreateItemFromArrayMethodWithoutAttributes()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertTrue($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => []])?->attributes()->empty());
        // null counts as missing:
        $this->assertTrue($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => null])?->attributes()->empty());
    }

    public function testCreateItemFromArrayMethodWithAttributesFromForm()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => [
                'option' => [4 => 67],
                'input' => ['card_text' => 'Hello', 'lines' => ['first', 'second']],
            ],
        ]);

        $this->assertSame(3, $item?->attributes()->count());
        $this->assertSame(67, $item?->attributes()->get(type: 'option', key: 4)?->value());
        $this->assertSame('Hello', $item?->attributes()->get(type: 'input', key: 'card_text')?->value());
        $this->assertSame(['first', 'second'], $item?->attributes()->get(type: 'input', key: 'lines')?->value());
    }

    public function testCreateItemFromArrayMethodWithAttributesFromFormHavingKeyWithDot()
    {
        // e.g. an input posted as attributes[input][card.text]:
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['input' => ['card.text' => 'Hello']],
        ]);

        $this->assertSame('Hello', $item?->attributes()->get(type: 'input', key: 'card.text')?->value());
    }

    public function testCreateItemFromArrayMethodWithStoredAttributes()
    {
        $attribute = new ItemAttribute(
            type: 'option',
            key: 4,
            value: 67,
            name: 'Color',
            displayValue: 'Red',
            public: true,
            priority: 10,
            meta: ['code' => 'RD'],
        );

        $storedItem = new Item(id: '1', cart: 'product', quantity: 2, attributes: new ItemAttributes($attribute));
        $item = $this->createItemFactory()->createItemFromArray(data: $storedItem->toArray());

        $this->assertSame($storedItem->toArray(), $item?->toArray());
        $this->assertSame($storedItem->key(), $item?->key());
    }

    public function testCreateItemFromArrayMethodWithStoredAttributesDoesNotCreatePrices()
    {
        // the item cart sets the prices again when resolving:
        $price = Factory::createPriceFactory()->createPrice(gross: '2.00');
        $attribute = new ItemAttribute(type: 'option', key: 4, value: 67, price: $price, total: $price);
        $storedItem = new Item(id: '1', cart: 'product', attributes: new ItemAttributes($attribute));

        $item = $this->createItemFactory()->createItemFromArray(data: $storedItem->toArray());

        $this->assertNull($item?->attributes()->get(type: 'option', key: 4)?->price());
        $this->assertNull($item?->attributes()->get(type: 'option', key: 4)?->total());
    }

    public function testCreateItemFromArrayMethodWithStoredAttributesUsesDefaultsIfInvalid()
    {
        // set again by the item cart when resolving, so invalid values become the defaults:
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => [
                [
                    'type' => 'option',
                    'key' => 4,
                    'value' => 67,
                    'name' => 1,
                    'display_value' => ['Red'],
                    'public' => 'yes',
                    'priority' => '10',
                    'meta' => 'code',
                ],
            ],
        ]);

        $attribute = $item?->attributes()->get(type: 'option', key: 4);

        $this->assertSame(67, $attribute?->value());
        $this->assertSame('', $attribute?->name());
        $this->assertSame('', $attribute?->displayValue());
        $this->assertFalse($attribute?->public());
        $this->assertSame(0, $attribute?->priority());
        $this->assertSame([], $attribute?->meta()->all());
    }

    public function testCreateItemFromArrayMethodWithStoredAttributesOnlyRequired()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => [['type' => 'input', 'key' => 'domain']],
        ]);

        $attribute = $item?->attributes()->get(type: 'input', key: 'domain');

        $this->assertNotNull($attribute);
        $this->assertNull($attribute?->value());
    }

    public function testCreateItemFromArrayMethodWithAttributesFromFormAndStored()
    {
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => [
                ['type' => 'option', 'key' => 4, 'value' => 67],
                'input' => ['domain' => 'example.com'],
            ],
        ]);

        $this->assertSame(67, $item?->attributes()->get(type: 'option', key: 4)?->value());
        $this->assertSame('example.com', $item?->attributes()->get(type: 'input', key: 'domain')?->value());
    }

    public function testCreateItemFromArrayMethodReturnsNullIfAttributesAreInvalid()
    {
        $itemFactory = $this->createItemFactory();

        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => 'option']));
        // the values of a type are not an array:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['option' => 67]]));
        // a stored attribute is not an array:
        $this->assertNull($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['option']]));
    }

    public function testCreateItemFromArrayMethodReturnsNullIfAttributesFromFormAreInvalid()
    {
        $itemFactory = $this->createItemFactory();

        // a value not storable:
        $this->assertNull($itemFactory->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['input' => ['domain' => new stdClass()]],
        ]));

        $this->assertNull($itemFactory->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['input' => ['lines' => ['first', new stdClass()]]],
        ]));

        // an empty type or key:
        $this->assertNull($itemFactory->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['' => ['domain' => 'example.com']],
        ]));

        $this->assertNull($itemFactory->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['input' => ['' => 'example.com']],
        ]));

        // near miss, a type with a dot, e.g. a manipulated form:
        $this->assertNull($itemFactory->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => ['input.card' => ['text' => 'Hello']],
        ]));
    }

    public function testCreateItemFromArrayMethodReturnsNullIfStoredAttributesAreInvalid()
    {
        $itemFactory = $this->createItemFactory();
        $invalidAttributes = [
            // the type is missing, empty, not a string or has a dot:
            ['key' => 4, 'value' => 67],
            ['type' => '', 'key' => 4, 'value' => 67],
            ['type' => 1, 'key' => 4, 'value' => 67],
            ['type' => 'option.color', 'key' => 4, 'value' => 67],
            // the key is missing, empty or not an int or string:
            ['type' => 'option', 'value' => 67],
            ['type' => 'option', 'key' => '', 'value' => 67],
            ['type' => 'option', 'key' => 4.5, 'value' => 67],
            ['type' => 'option', 'key' => null, 'value' => 67],
            // the value or the meta not storable:
            ['type' => 'option', 'key' => 4, 'value' => new stdClass()],
            ['type' => 'option', 'key' => 4, 'value' => 67, 'meta' => ['code' => new stdClass()]],
        ];

        foreach ($invalidAttributes as $attribute) {
            $this->assertNull(
                $itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'product', 'attributes' => [$attribute]]),
                json_encode($attribute) ?: '',
            );
        }
    }

    public function testCreateItemFromArrayMethodReturnsNullIfOneAttributeIsInvalid()
    {
        // all or nothing, no attribute is dropped silently:
        $item = $this->createItemFactory()->createItemFromArray(data: [
            'id' => '1',
            'cart' => 'product',
            'attributes' => [
                ['type' => 'option', 'key' => 4, 'value' => 67],
                ['type' => '', 'key' => 5, 'value' => 68],
            ],
        ]);

        $this->assertNull($item);
    }

    public function testCreateItemFromArrayMethodInvalidIdMessages()
    {
        $this->assertSame('Item id must be a positive int or a non-empty string', $this->createMessage(data: ['cart' => 'product']));
        $this->assertSame('Item id must be a positive int or a non-empty string', $this->createMessage(data: ['id' => 0, 'cart' => 'product']));
        $this->assertSame('Item id must be a positive int or a non-empty string', $this->createMessage(data: ['id' => '  ', 'cart' => 'product']));
        $this->assertSame('Item id must not be longer than 191 characters', $this->createMessage(data: ['id' => str_repeat('a', 192), 'cart' => 'product']));
    }

    public function testCreateItemFromArrayMethodInvalidCartMessages()
    {
        $this->assertSame('Item cart must be a non-empty string', $this->createMessage(data: ['id' => '1']));
        $this->assertSame('Item cart must be a non-empty string', $this->createMessage(data: ['id' => '1', 'cart' => 1]));
        $this->assertSame('Item cart [licence] does not exist', $this->createMessage(data: ['id' => '1', 'cart' => 'licence']));
    }

    public function testCreateItemFromArrayMethodInvalidQuantityMessages()
    {
        $this->assertSame('Item quantity must be an int or an int string', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'quantity' => '1.5']));
        $this->assertSame('Item quantity must be an int or an int string', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'quantity' => true]));
        $this->assertSame('Item quantity must be at least 1', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'quantity' => '0']));
    }

    public function testCreateItemFromArrayMethodInvalidAttributesMessages()
    {
        $this->assertSame('Item attributes must be an array', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => 'option']));
        $this->assertSame('Item attributes [option] must be an array', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['option' => 67]]));
        $this->assertSame('Item attributes [0] must be an array', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['option']]));
        // the messages of the attribute:
        $this->assertSame('Item attribute type must not contain a dot', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['input.card' => ['text' => 'Hello']]]));
        $this->assertSame(
            'Item attribute [input.domain] must be a scalar, null or an array of those',
            $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => ['input' => ['domain' => new stdClass()]]]),
        );
    }

    public function testCreateItemFromArrayMethodInvalidStoredAttributesMessages()
    {
        $this->assertSame('Item attribute type must be a string', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => [['key' => 4]]]));
        $this->assertSame('Item attribute key must be an int or a string', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => [['type' => 'option', 'key' => 4.5]]]));
        // the messages of the attribute:
        $this->assertSame('Item attribute type must not be empty', $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => [['type' => '', 'key' => 4]]]));
        $this->assertSame(
            'Item attribute [option.4.meta.code] must be a scalar, null or an array of those',
            $this->createMessage(data: ['id' => '1', 'cart' => 'product', 'attributes' => [['type' => 'option', 'key' => 4, 'meta' => ['code' => new stdClass()]]]]),
        );
    }
}