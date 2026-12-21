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

namespace Tobento\Service\Cart\Test;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tobento\Service\Cart\Cart;
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\CartCreateException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Collection\StrictTypedData;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Money\Price\PriceCalculator;

class CartFactoryTest extends TestCase
{
    /**
     * Returns the stored data of a cart with a pen (id 1, 4.50).
     *
     * @return array<string, mixed>
     */
    protected function storedData(): array
    {
        return [
            'id' => 'a3f9c2',
            'user_id' => 5,
            'created_at' => '2026-03-01T12:00:00+00:00',
            'updated_at' => '2026-03-02T12:00:00+00:00',
            'items' => [
                ['id' => '1', 'cart' => 'product', 'quantity' => 2, 'attributes' => []],
            ],
            'data' => ['order' => ['comment' => 'Please ring twice']],
        ];
    }

    public function testThatImplementsCartFactoryInterface()
    {
        $this->assertInstanceOf(CartFactoryInterface::class, Factory::createCartFactory());
    }

    public function testCreateCartMethod()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2');

        $this->assertInstanceOf(Cart::class, $cart);
        $this->assertSame('a3f9c2', $cart->id());
        $this->assertNull($cart->userId());
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame([], $cart->data()->all());
        // the updated date is the created date:
        $this->assertSame($cart->createdAt(), $cart->updatedAt());
    }

    public function testCreateCartMethodWithAllParameters()
    {
        $createdAt = new DateTimeImmutable('2026-03-01 12:00:00');
        $updatedAt = new DateTimeImmutable('2026-03-02 12:00:00');

        $cart = Factory::createCartFactory()->createCart(
            id: 'a3f9c2',
            userId: 'u-7',
            createdAt: $createdAt,
            updatedAt: $updatedAt,
            data: ['order' => ['comment' => 'Please ring twice']],
        );

        $this->assertSame('u-7', $cart->userId());
        $this->assertSame($createdAt, $cart->createdAt());
        $this->assertSame($updatedAt, $cart->updatedAt());
        $this->assertSame('Please ring twice', $cart->data()->string(key: 'order.comment'));
    }

    public function testCreateCartMethodUsesServices()
    {
        // the item carts and modifiers of the factory:
        $modifiers = new Modifiers(new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'modified'),
        ));

        $cart = Factory::createCartFactory(modifiers: $modifiers)
            ->createCart(id: 'a3f9c2')
            ->withAddedItem(new Item(id: '1', cart: 'product'));

        $this->assertSame('Pen', $cart->items()->get(key: 'product-1')?->title());
        $this->assertSame('CHF', $cart->total()->currencyKey());
        $this->assertSame('modified', $cart->messages()->first()?->message());
    }

    public function testCreateCartMethodWithLenientData()
    {
        // strings exactly representing a type are valid as that type:
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['count' => '3']);

        $this->assertSame(3, $cart->data()->int(key: 'count'));
    }

    public function testCreateCartMethodThrowsCartCreateExceptionIfIdIsEmpty()
    {
        try {
            Factory::createCartFactory()->createCart(id: '', userId: 5, data: ['a' => 'b']);
            $this->fail('No exception thrown');
        } catch (CartCreateException $e) {
            $this->assertSame('Cart id must not be empty', $e->getMessage());
            $this->assertSame(['id' => '', 'user_id' => 5, 'data' => ['a' => 'b']], $e->data());
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function testCreateCartMethodThrowsCartCreateExceptionIfDataIsNotStorable()
    {
        $this->expectException(CartCreateException::class);
        $this->expectExceptionMessage('Cart data [data.order.date] must be a scalar, null or an array of those');

        Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['order' => ['date' => new DateTimeImmutable()]]);
    }

    public function testCreateCartFromArrayMethod()
    {
        $cart = Factory::createCartFactory()->createCartFromArray($this->storedData());

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame(5, $cart->userId());
        $this->assertSame('2026-03-01T12:00:00+00:00', $cart->createdAt()->format('c'));
        $this->assertSame('2026-03-02T12:00:00+00:00', $cart->updatedAt()->format('c'));
        $this->assertSame(2, $cart->items()->get(key: 'product-1')?->quantity());
        $this->assertSame('Please ring twice', $cart->data()->string(key: 'order.comment'));
        $this->assertSame(0, $cart->droppedItems()->count());
        $this->assertFalse($cart->messages()->has());
    }

    public function testCreateCartFromArrayMethodWithToArrayOfCart()
    {
        // stored and created again:
        $cartFactory = Factory::createCartFactory();
        $cart = $cartFactory->createCartFromArray($this->storedData());

        $this->assertSame($cart->toArray(), $cartFactory->createCartFromArray($cart->toArray())->toArray());
    }

    public function testCreateCartFromArrayMethodWithIdOnly()
    {
        $cart = Factory::createCartFactory()->createCartFromArray(['id' => 'a3f9c2']);

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertNull($cart->userId());
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame([], $cart->data()->all());
        $this->assertSame($cart->createdAt(), $cart->updatedAt());
    }

    public function testCreateCartFromArrayMethodWithStringUserId()
    {
        $cart = Factory::createCartFactory()->createCartFromArray(['id' => 'a3f9c2', 'user_id' => 'u-7']);

        $this->assertSame('u-7', $cart->userId());
    }

    public function testCreateCartFromArrayMethodDropsItemNoLongerAvailable()
    {
        // e.g. the product was deleted: dropped with the reason, so the cart is stored again without it:
        $data = $this->storedData();
        $data['items'][] = ['id' => '99', 'cart' => 'product', 'quantity' => 1, 'attributes' => []];

        $cart = Factory::createCartFactory()->createCartFromArray($data);

        $this->assertSame(['product-1'], array_keys($cart->items()->all()));
        $this->assertTrue($cart->droppedItems()->has(key: 'product-99'));
        $this->assertSame('The product is not available.', $cart->droppedItems()->messages()->first()?->message());
    }

    public function testCreateCartFromArrayMethodSkipsInvalidItemData()
    {
        // e.g. an item cart no longer existing, with a message:
        $data = $this->storedData();
        $data['items'][] = ['id' => '2', 'cart' => 'voucher', 'quantity' => 1, 'attributes' => []];

        $cart = Factory::createCartFactory()->createCartFromArray($data);

        $this->assertSame(['product-1'], array_keys($cart->items()->all()));
        $this->assertSame(['An item in your cart is no longer available and was removed.'], array_map(
            fn ($message): string => $message->message(),
            $cart->messages()->all(),
        ));
    }

    public function testCreateCartFromArrayMethodSkipsItemDataNotArray()
    {
        $data = $this->storedData();
        $data['items'][] = 'invalid';

        $cart = Factory::createCartFactory()->createCartFromArray($data);

        $this->assertSame(['product-1'], array_keys($cart->items()->all()));
        $this->assertFalse($cart->messages()->has());
    }

    public function testCreateCartFromArrayMethodWithItemsNotArray()
    {
        $data = $this->storedData();
        $data['items'] = 'invalid';

        $this->assertSame(0, Factory::createCartFactory()->createCartFromArray($data)->items()->count());
    }

    /**
     * Asserts that creating a cart from the data throws, with the whole stored data.
     *
     * @param array<array-key, mixed> $data
     */
    protected function assertCreateCartFromArrayThrows(array $data, string $message): void
    {
        try {
            Factory::createCartFactory()->createCartFromArray($data);
            $this->fail('No exception thrown');
        } catch (CartCreateException $e) {
            $this->assertSame($message, $e->getMessage());
            $this->assertSame($data, $e->data());
        }
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfIdIsMissing()
    {
        $this->assertCreateCartFromArrayThrows(data: [], message: 'Cart id must be a non-empty string');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfIdIsEmpty()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => ' '], message: 'Cart id must be a non-empty string');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfIdIsNotString()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 5], message: 'Cart id must be a non-empty string');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfUserIdIsInvalid()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 'a3f9c2', 'user_id' => 1.5], message: 'Cart user_id must be null, an int or a string');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfCreatedAtIsNotString()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 'a3f9c2', 'created_at' => 1735732800], message: 'Cart created_at must be null or a date string');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfCreatedAtIsInvalid()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 'a3f9c2', 'created_at' => 'yesterday-ish'], message: 'Cart created_at must be a valid date');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfUpdatedAtIsInvalid()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 'a3f9c2', 'updated_at' => 'invalid'], message: 'Cart updated_at must be a valid date');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfDataIsNotArray()
    {
        $this->assertCreateCartFromArrayThrows(data: ['id' => 'a3f9c2', 'data' => 'invalid'], message: 'Cart data must be an array');
    }

    public function testCreateCartFromArrayMethodThrowsCartCreateExceptionIfDataIsNotStorable()
    {
        // thrown by createCart(), with the whole stored data too:
        $this->assertCreateCartFromArrayThrows(
            data: ['id' => 'a3f9c2', 'data' => ['a' => new stdClass()]],
            message: 'Cart data [data.a] must be a scalar, null or an array of those',
        );
    }

    public function testCreateDataMethodCanBeOverridden()
    {
        // e.g. strict typed data:
        $itemCarts = Factory::createItemCarts();
        $cartFactory = new class(
            itemFactory: new ItemFactory(itemCarts: $itemCarts),
            itemCarts: $itemCarts,
            modifiers: new Modifiers(),
            priceCalculator: new PriceCalculator(),
            priceFactory: Factory::createPriceFactory(),
        ) extends CartFactory {
            protected function createData(array $data): TypedDataInterface
            {
                return new StrictTypedData($data);
            }
        };

        $cart = $cartFactory->createCart(id: 'a3f9c2', data: ['count' => '3']);

        $this->assertInstanceOf(StrictTypedData::class, $cart->data());
        // near miss, the lenient default:
        $this->assertSame(3, Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['count' => '3'])->data()->int(key: 'count'));
    }
}