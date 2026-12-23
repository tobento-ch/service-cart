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
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tobento\Service\Cart\Cart;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Exception\LogicException;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\Items;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Test\Mock\ProductItemCart;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\Totals;
use Tobento\Service\Collection\LenientTypedData;
use Tobento\Service\Message\Messages;
use Tobento\Service\Money\Price\PriceCalculator;

class CartTest extends TestCase
{
    /**
     * Returns a cart with the item carts 'product' (Pen 4.50, Ink 2.00) and 'licence' (not removable, no shipping).
     *
     * @param array<int, ModifierInterface> $modifiers
     */
    protected function createCart(array $modifiers = [], string $id = 'a3f9c2'): Cart
    {
        $licenceItemCart = new class() extends AbstractItemCart {
            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                $price = Factory::createPriceFactory()->createPrice(gross: '290.00');

                return ResolvedItem::fromItem(item: $item, title: 'Licence', price: $price, total: $price)
                    ->withRemovable(removable: false)
                    ->withShipping(shipping: new Shipping(required: false))
                    ->withPayment(payment: new Payment(methods: new Methods(allowed: ['invoice', 'card'])));
            }
        };

        $itemCarts = new ItemCarts()
            ->add(key: 'product', itemCart: new ProductItemCart(priceFactory: Factory::createPriceFactory()))
            ->add(key: 'licence', itemCart: $licenceItemCart);

        return Factory::createCartFactory(itemCarts: $itemCarts, modifiers: new Modifiers(...$modifiers))->createCart(id: $id);
    }

    protected function createPen(int $quantity = 1): Item
    {
        return new Item(id: '1', cart: 'product', quantity: $quantity);
    }

    protected function createInk(): Item
    {
        return new Item(id: '2', cart: 'product');
    }

    /**
     * Returns the messages of the cart.
     *
     * @return array<int, string>
     */
    protected function messages(CartInterface $cart): array
    {
        $messages = [];

        foreach ($cart->messages()->all() as $message) {
            $messages[] = $message->message();
        }

        return $messages;
    }

    /**
     * Returns a totals modifier adding a total, e.g. the shipping costs.
     */
    protected function createTotalModifier(string $key, string $gross): CallableModifier
    {
        return new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withTotals($cart->totals()->withTotal(new Total(
                key: $key,
                title: ucfirst($key),
                price: Factory::createPriceFactory()->createPrice(gross: $gross),
            ))),
        );
    }

    public function testThatImplementsInterfaces()
    {
        $cart = $this->createCart();

        $this->assertInstanceOf(CartInterface::class, $cart);
        $this->assertInstanceOf(JsonSerializable::class, $cart);
    }

    public function testConstructorWithAllParameters()
    {
        $createdAt = new DateTimeImmutable('2026-03-01 12:00:00');
        $updatedAt = new DateTimeImmutable('2026-03-02 12:00:00');
        $items = new Items();
        $messages = new Messages();
        $messages->add(level: 'info', message: 'Welcome back');

        $cart = new Cart(
            id: 'a3f9c2',
            itemCarts: Factory::createItemCarts(),
            modifiers: new Modifiers(),
            priceCalculator: new PriceCalculator(),
            priceFactory: Factory::createPriceFactory(),
            createdAt: $createdAt,
            updatedAt: $updatedAt,
            userId: 5,
            items: $items,
            data: new LenientTypedData(['order' => ['comment' => 'Please ring twice']]),
            messages: $messages,
        );

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame($createdAt, $cart->createdAt());
        $this->assertSame($updatedAt, $cart->updatedAt());
        $this->assertSame(5, $cart->userId());
        $this->assertSame($items, $cart->addedItems());
        $this->assertSame('Please ring twice', $cart->data()->string(key: 'order.comment'));
        // the calculated messages, a copy including the messages of the modifiers:
        $this->assertSame(['Welcome back'], $this->messages($cart));
    }

    public function testDefaultValues()
    {
        $cart = new Cart(
            id: 'a3f9c2',
            itemCarts: Factory::createItemCarts(),
            modifiers: new Modifiers(),
            priceCalculator: new PriceCalculator(),
            priceFactory: Factory::createPriceFactory(),
        );

        // the updated date is the created date:
        $this->assertSame($cart->createdAt(), $cart->updatedAt());
        $this->assertNull($cart->userId());
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame([], $cart->data()->all());
        $this->assertFalse($cart->messages()->has());
        $this->assertSame(0, $cart->droppedItems()->count());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfIdIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart id must not be empty');

        $this->createCart(id: ' ');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfDataIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart data [data.order.date] must be a scalar, null or an array of those');

        new Cart(
            id: 'a3f9c2',
            itemCarts: Factory::createItemCarts(),
            modifiers: new Modifiers(),
            priceCalculator: new PriceCalculator(),
            priceFactory: Factory::createPriceFactory(),
            data: new LenientTypedData(['order' => ['date' => new DateTimeImmutable()]]),
        );
    }

    public function testWithUpdatedAtMethodReturnsNewInstance()
    {
        $cart = $this->createCart();
        $updatedAt = new DateTimeImmutable('2026-04-01 12:00:00');
        $newCart = $cart->withUpdatedAt(updatedAt: $updatedAt);

        $this->assertNotSame($cart, $newCart);
        $this->assertSame($updatedAt, $newCart->updatedAt());
        $this->assertSame($cart->createdAt(), $cart->updatedAt());
    }

    public function testWithUserIdMethodReturnsNewInstance()
    {
        $cart = $this->createCart();
        $newCart = $cart->withUserId(userId: 'u-7');

        $this->assertNotSame($cart, $newCart);
        $this->assertNull($cart->userId());
        $this->assertSame('u-7', $newCart->userId());
        $this->assertNull($newCart->withUserId(userId: null)->userId());
    }

    public function testWithDataMethodReturnsNewInstance()
    {
        $cart = $this->createCart();
        $newCart = $cart->withData(key: 'order.comment', value: 'Please ring twice');

        $this->assertNotSame($cart, $newCart);
        $this->assertSame([], $cart->data()->all());
        $this->assertSame(['order' => ['comment' => 'Please ring twice']], $newCart->data()->all());
    }

    public function testWithDataMethodKeepsOtherData()
    {
        $cart = $this->createCart()
            ->withData(key: 'order.comment', value: 'Please ring twice')
            ->withData(key: 'order.date', value: '2026-03-01')
            ->withData(key: 'shipping', value: ['parcel' => 'post']);

        $this->assertSame(['order' => ['comment' => 'Please ring twice', 'date' => '2026-03-01'], 'shipping' => ['parcel' => 'post']], $cart->data()->all());
    }

    public function testWithDataMethodWithTypedGetters()
    {
        // strings exactly representing a type are valid as that type, e.g. from a form:
        $cart = $this->createCart()->withData(key: 'order.count', value: '3');

        $this->assertSame(3, $cart->data()->int(key: 'order.count'));
    }

    public function testWithDataMethodResetsCalculation()
    {
        // e.g. a modifier depending on the chosen shipping:
        $modifier = $this->createTotalModifier(key: 'shipping', gross: '7.00');
        $cart = $this->createCart(modifiers: [new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->data()->string(key: 'shipping') === 'post' ? $modifier->modifyTotals($cart) : $cart,
        )]);

        $this->assertNull($cart->totals()->get(key: 'shipping'));
        $this->assertNotNull($cart->withData(key: 'shipping', value: 'post')->totals()->get(key: 'shipping'));
    }

    public function testWithDataMethodThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart data key must not be empty');

        $this->createCart()->withData(key: ' ', value: 'value');
    }

    public function testWithDataMethodThrowsInvalidArgumentExceptionIfValueIsNotStorable()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart data [order.dates.0] must be a scalar, null or an array of those');

        $this->createCart()->withData(key: 'order.dates', value: [new stdClass()]);
    }

    public function testWithDataMethodThrowsLogicExceptionWhileModifiersRun()
    {
        $cart = $this->createCart(modifiers: [new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withData(key: 'order.comment', value: 'changed'),
        )]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Cart data cannot be changed while modifiers or an item cart are running');

        $cart->totals();
    }

    public function testWithoutDataMethod()
    {
        $cart = $this->createCart()
            ->withData(key: 'order.comment', value: 'Please ring twice')
            ->withData(key: 'order.date', value: '2026-03-01')
            ->withData(key: 'shipping', value: 'post');

        $this->assertSame(['order' => ['date' => '2026-03-01'], 'shipping' => 'post'], $cart->withoutData(key: 'order.comment')->data()->all());
        // all below the key:
        $this->assertSame(['shipping' => 'post'], $cart->withoutData(key: 'order')->data()->all());
        // an unknown key:
        $this->assertSame($cart->data()->all(), $cart->withoutData(key: 'unknown')->data()->all());
    }

    public function testWithoutDataMethodThrowsLogicExceptionWhileModifiersRun()
    {
        $cart = $this->createCart(modifiers: [new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withoutData(key: 'order'),
        )]);

        $this->expectException(LogicException::class);

        $cart->items();
    }

    public function testAddedItemsMethodWithoutModifiers()
    {
        // the stored items, without e.g. a gift item added by a modifier:
        $gift = ResolvedItem::fromItem(
            item: new Item(id: 'gift', cart: 'product'),
            title: 'Gift',
            price: Factory::createPriceFactory()->createPrice(gross: '0'),
            total: Factory::createPriceFactory()->createPrice(gross: '0'),
        );

        $cart = $this->createCart(modifiers: [new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withItems($cart->items()->withItem($gift)),
        )])->withAddedItem($this->createPen());

        $this->assertSame(['product-1'], array_keys($cart->addedItems()->all()));
        $this->assertSame(['product-1', 'product-gift'], array_keys($cart->items()->all()));
    }

    public function testWithAddedItemMethodAddsResolvedItem()
    {
        $cart = $this->createCart();
        $newCart = $cart->withAddedItem($this->createPen(quantity: 2));
        $item = $newCart->items()->get(key: 'product-1');

        $this->assertNotSame($cart, $newCart);
        $this->assertSame(0, $cart->items()->count());
        $this->assertSame('Pen', $item?->title());
        $this->assertSame('9.00', $item?->total()->gross()->value());
    }

    public function testWithAddedItemMethodAddsQuantityToExistingItem()
    {
        $cart = $this->createCart()
            ->withAddedItem($this->createPen(quantity: 2))
            ->withAddedItem($this->createPen(quantity: 3));

        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(5, $cart->items()->get(key: 'product-1')?->quantity());
    }

    public function testWithAddedItemMethodWithItemNotResolved()
    {
        // e.g. the product does not exist, the reason in the messages:
        $cart = $this->createCart()->withAddedItem(new Item(id: '99', cart: 'product'));

        $this->assertSame(0, $cart->items()->count());
        $this->assertSame(['The product is not available.'], $this->messages($cart));
    }

    public function testWithAddedItemMethodWithUnknownItemCart()
    {
        $cart = $this->createCart()->withAddedItem(new Item(id: '1', cart: 'voucher'));
        $message = $cart->messages()->first();

        $this->assertSame(0, $cart->items()->count());
        $this->assertSame('The item could not be found.', $message?->message());
        // for logging, not shown to the customer:
        $this->assertSame(['id' => '1', 'cart' => 'voucher'], $message?->context());
    }

    public function testWithAddedItemMethodDoesNotChangeOriginalMessages()
    {
        $cart = $this->createCart();
        $cart->withAddedItem(new Item(id: '99', cart: 'product'));

        $this->assertFalse($cart->messages()->has());
    }

    public function testWithUpdatedItemMethodSetsQuantity()
    {
        // e.g. changed on the cart page, not added:
        $cart = $this->createCart()
            ->withAddedItem($this->createPen(quantity: 2))
            ->withUpdatedItem($this->createPen(quantity: 5));

        $this->assertSame(5, $cart->items()->get(key: 'product-1')?->quantity());
        $this->assertSame('22.50', $cart->total()->gross()->value());
    }

    public function testWithUpdatedItemMethodWithItemNotResolved()
    {
        $cart = $this->createCart()->withUpdatedItem(new Item(id: '99', cart: 'product'));

        $this->assertSame(['The product is not available.'], $this->messages($cart));
    }

    public function testWithoutItemMethodRemovesItem()
    {
        $cart = $this->createCart()->withAddedItem($this->createPen())->withAddedItem($this->createInk());
        $newCart = $cart->withoutItem(key: 'product-1');

        $this->assertNotSame($cart, $newCart);
        $this->assertSame(['product-2'], array_keys($newCart->items()->all()));
        $this->assertSame(2, $cart->items()->count());
    }

    public function testWithoutItemMethodWithUnknownKeyReturnsSameCart()
    {
        $cart = $this->createCart()->withAddedItem($this->createPen());

        $this->assertSame($cart, $cart->withoutItem(key: 'product-99'));
    }

    public function testWithoutItemMethodKeepsItemNotRemovable()
    {
        // e.g. a licence, with the reason:
        $cart = $this->createCart()->withAddedItem(new Item(id: '1', cart: 'licence'));
        $newCart = $cart->withoutItem(key: 'licence-1');

        $this->assertSame(1, $newCart->items()->count());
        $this->assertSame(['Licence cannot be removed from your cart.'], array_map(
            fn ($message): string => strtr($message->message(), $message->parameters()),
            $newCart->messages()->all(),
        ));
    }

    public function testDroppedItemsMethodIsEmptyByDefault()
    {
        $this->assertSame(0, $this->createCart()->withAddedItem($this->createPen())->droppedItems()->count());
    }

    public function testWithLoadedItemMethodAddsResolvedItem()
    {
        $cart = $this->createCart()->withLoadedItem($this->createPen(quantity: 2));

        $this->assertSame(2, $cart->items()->get(key: 'product-1')?->quantity());
        $this->assertSame(0, $cart->droppedItems()->count());
    }

    public function testWithLoadedItemMethodDropsItemNotResolved()
    {
        // e.g. the product is no longer available: dropped with the reason, not in the cart messages:
        $item = new Item(id: '99', cart: 'product');
        $cart = $this->createCart()->withLoadedItem($item);

        $this->assertSame(0, $cart->items()->count());
        $this->assertTrue($cart->droppedItems()->has(key: 'product-99'));
        $this->assertSame('The product is not available.', $cart->droppedItems()->messages()->first()?->message());
        $this->assertFalse($cart->messages()->has());
    }

    public function testWithLoadedItemMethodDropsItemOfUnknownItemCart()
    {
        $cart = $this->createCart()->withLoadedItem(new Item(id: '1', cart: 'voucher'));

        $this->assertTrue($cart->droppedItems()->has(key: 'voucher-1'));
        $this->assertSame('An item in your cart is no longer available and was removed.', $cart->droppedItems()->messages()->first()?->message());
    }

    public function testItemsMethodWithModifier()
    {
        // e.g. a gift item added by an items modifier:
        $gift = ResolvedItem::fromItem(
            item: new Item(id: 'gift', cart: 'product'),
            title: 'Gift',
            price: Factory::createPriceFactory()->createPrice(gross: '0'),
            total: Factory::createPriceFactory()->createPrice(gross: '0'),
        );

        $cart = $this->createCart(modifiers: [new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withItems($cart->items()->withItem($gift)),
        )])->withAddedItem($this->createPen());

        $this->assertSame($gift, $cart->items()->get(key: 'product-gift'));
    }

    public function testItemsMethodCalculatesOnce()
    {
        $calls = 0;
        $cart = $this->createCart(modifiers: [new CallableModifier(
            items: function (CartInterface $cart) use (&$calls): CartInterface {
                $calls++;
                return $cart;
            },
        )])->withAddedItem($this->createPen());

        $cart->items();
        $cart->totals();
        $cart->total();
        $cart->shipping();
        $cart->messages();

        $this->assertSame(1, $calls);

        // a change calculates again:
        $cart->withAddedItem($this->createInk())->items();
        $this->assertSame(2, $calls);
    }

    public function testTotalsMethod()
    {
        $cart = $this->createCart(modifiers: [$this->createTotalModifier(key: 'shipping', gross: '7.00')])->withAddedItem($this->createPen());

        $this->assertSame(['shipping'], array_keys($cart->totals()->all()));
    }

    public function testTotalsMethodWithoutModifiers()
    {
        $this->assertSame(0, $this->createCart()->totals()->count());
    }

    public function testItemsTotalMethod()
    {
        $cart = $this->createCart(modifiers: [$this->createTotalModifier(key: 'shipping', gross: '7.00')])
            ->withAddedItem($this->createPen(quantity: 2))
            ->withAddedItem($this->createInk());

        // without the totals:
        $this->assertSame('11.00', $cart->itemsTotal()->gross()->value());
    }

    public function testItemsTotalMethodIfEmpty()
    {
        // a zero price in the currency of the customer:
        $total = $this->createCart()->itemsTotal();

        $this->assertTrue($total->gross()->isZero());
        $this->assertSame('CHF', $total->currencyKey());
    }

    public function testTotalMethod()
    {
        $cart = $this->createCart(modifiers: [
            $this->createTotalModifier(key: 'shipping', gross: '7.00'),
            $this->createTotalModifier(key: 'voucher', gross: '-5.00'),
        ])->withAddedItem($this->createPen(quantity: 2));

        // 9.00 + 7.00 - 5.00:
        $this->assertSame('11.00', $cart->total()->gross()->value());
    }

    public function testTotalMethodWithMixedTotalKeys()
    {
        // a numeric total key becomes an int key, mixed with the string keys:
        $cart = $this->createCart(modifiers: [
            $this->createTotalModifier(key: 'shipping', gross: '7.00'),
            $this->createTotalModifier(key: '42', gross: '-5.00'),
        ])->withAddedItem($this->createPen(quantity: 2));

        // 9.00 + 7.00 - 5.00:
        $this->assertSame('11.00', $cart->total()->gross()->value());
    }

    public function testTotalMethodIfEmpty()
    {
        $this->assertTrue($this->createCart()->total()->gross()->isZero());
    }

    public function testTotalMethodWhileModifiersRunIsTotalSoFar()
    {
        // e.g. a fee of the total so far:
        $totals = [];
        $cart = $this->createCart(modifiers: [
            $this->createTotalModifier(key: 'shipping', gross: '7.00'),
            new CallableModifier(totals: function (CartInterface $cart) use (&$totals): CartInterface {
                $totals[] = $cart->total()->gross()->value();
                return $cart;
            }),
            $this->createTotalModifier(key: 'voucher', gross: '-5.00'),
        ])->withAddedItem($this->createPen(quantity: 2));

        $cart->total();

        $this->assertSame(['16.00'], $totals);
    }

    public function testShippingMethodMergedFromItems()
    {
        $cart = $this->createCart()->withAddedItem($this->createPen());

        $this->assertTrue($cart->shipping()->required());
    }

    public function testShippingMethodNotRequiredIfNoItemRequiresShipping()
    {
        // e.g. a licence only:
        $this->assertFalse($this->createCart()->withAddedItem(new Item(id: '1', cart: 'licence'))->shipping()->required());
        $this->assertFalse($this->createCart()->shipping()->required());
    }

    public function testShippingMethodSetByModifier()
    {
        // replaced, not merged with the items again:
        $cart = $this->createCart(modifiers: [new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withShipping($cart->shipping()->withMethods(new Methods(allowed: ['post']))),
        )])->withAddedItem($this->createPen());

        $this->assertSame(['post'], $cart->shipping()->methods()->allowed());
    }

    public function testPaymentMethodMergedFromItems()
    {
        $cart = $this->createCart()->withAddedItem(new Item(id: '1', cart: 'licence'));

        $this->assertTrue($cart->payment()->required());
        $this->assertSame(['invoice', 'card'], $cart->payment()->methods()->allowed());
    }

    public function testPaymentMethodNotRequiredIfTotalIsZero()
    {
        $cart = $this->createCart(modifiers: [$this->createTotalModifier(key: 'voucher', gross: '-4.50')])->withAddedItem($this->createPen());

        $this->assertFalse($cart->payment()->required());
        // near miss, without the voucher:
        $this->assertTrue($this->createCart()->withAddedItem($this->createPen())->payment()->required());
        $this->assertFalse($this->createCart()->payment()->required());
    }

    public function testPaymentMethodSetByModifierIsMerged()
    {
        // e.g. invoice not allowed above a total, merged with the items:
        $cart = $this->createCart(modifiers: [new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withPayment(new Payment(methods: new Methods(excluded: ['invoice']))),
        )])->withAddedItem(new Item(id: '1', cart: 'licence'));

        $this->assertFalse($cart->payment()->allows(method: 'invoice'));
        $this->assertTrue($cart->payment()->allows(method: 'card'));
        // near miss, not allowed by the items:
        $this->assertFalse($cart->payment()->allows(method: 'twint'));
    }

    public function testOrderableMethod()
    {
        $this->assertTrue($this->createCart()->withAddedItem($this->createPen())->orderable());
        // nothing to order:
        $this->assertFalse($this->createCart()->orderable());
    }

    public function testMessagesMethodWithMessagesOfModifiers()
    {
        $cart = $this->createCart(modifiers: [new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'The voucher is not valid.'),
        )])->withMessage(level: 'success', message: 'Pen was added to your cart.');

        $this->assertSame(['Pen was added to your cart.', 'The voucher is not valid.'], $this->messages($cart));
    }

    public function testWithMessageMethodReturnsNewInstance()
    {
        $cart = $this->createCart();
        $newCart = $cart->withMessage(level: 'success', message: ':title was added to your cart.', parameters: [':title' => 'Pen']);

        $this->assertNotSame($cart, $newCart);
        $this->assertFalse($cart->messages()->has());
        $this->assertSame('success', $newCart->messages()->first()?->level());
        $this->assertSame([':title' => 'Pen'], $newCart->messages()->first()?->parameters());
    }

    public function testWithMessagesMethodReplacesMessages()
    {
        $messages = new Messages();
        $cart = $this->createCart()->withMessage(level: 'info', message: 'first')->withMessages(messages: $messages);

        $this->assertFalse($cart->messages()->has());
    }

    public function testWithItemsMethodThrowsLogicExceptionIfNotModifier()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('withItems() is for modifiers only, use withAddedItem(), withUpdatedItem() or withoutItem()');

        $this->createCart()->withItems(new Items());
    }

    public function testWithTotalsMethodThrowsLogicExceptionIfNotModifier()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('withTotals() is for modifiers only');

        $this->createCart()->withTotals(new Totals());
    }

    public function testWithShippingMethodThrowsLogicExceptionIfNotModifier()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('withShipping() is for modifiers only');

        $this->createCart()->withShipping(new Shipping());
    }

    public function testWithPaymentMethodThrowsLogicExceptionIfNotModifier()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('withPayment() is for modifiers only');

        $this->createCart()->withPayment(new Payment());
    }

    public function testToArrayMethod()
    {
        $cart = $this->createCart()
            ->withUserId(userId: 5)
            ->withUpdatedAt(updatedAt: new DateTimeImmutable('2026-03-02T12:00:00+00:00'))
            ->withAddedItem($this->createPen(quantity: 2))
            ->withData(key: 'order.comment', value: 'Please ring twice');

        $array = $cart->toArray();

        $this->assertSame(['id', 'user_id', 'created_at', 'updated_at', 'items', 'data'], array_keys($array));
        $this->assertSame('a3f9c2', $array['id']);
        $this->assertSame(5, $array['user_id']);
        $this->assertSame('2026-03-02T12:00:00+00:00', $array['updated_at']);
        $this->assertSame([['id' => '1', 'cart' => 'product', 'quantity' => 2, 'attributes' => []]], $array['items']);
        $this->assertSame(['order' => ['comment' => 'Please ring twice']], $array['data']);
    }

    public function testToArrayMethodWithoutCalculatedValues()
    {
        // e.g. a gift item and the totals of the modifiers are not stored:
        $cart = $this->createCart(modifiers: [$this->createTotalModifier(key: 'shipping', gross: '7.00')])->withAddedItem($this->createPen());

        $this->assertSame(1, count($cart->toArray()['items']));
        $this->assertArrayNotHasKey('totals', $cart->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $cart = $this->createCart()->withAddedItem($this->createPen());

        $this->assertSame($cart->toArray(), $cart->jsonSerialize());
        $this->assertSame(json_encode($cart->toArray()), json_encode($cart));
    }

    public function testMessagesAreClonedWithCart()
    {
        // the messages are mutable, so a new cart must not share them:
        $cart = $this->createCart();
        $newCart = $cart->withUserId(userId: 5);
        $newCart->messages()->add(level: 'info', message: 'added');

        $this->assertFalse($cart->messages()->has());
    }
}