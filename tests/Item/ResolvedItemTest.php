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
use Tobento\Service\Cart\Item\ItemAttributesInterface;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Payment\PaymentInterface;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Support\HtmlString;

class ResolvedItemTest extends TestCase
{
    protected function createPrice(string $gross = '4.50'): PriceInterface
    {
        return Factory::createPriceFactory()->createPrice(gross: $gross);
    }

    protected function createItem(): ResolvedItem
    {
        return new ResolvedItem(
            id: '1',
            cart: 'product',
            title: 'Pen',
            price: $this->createPrice(gross: '4.50'),
            total: $this->createPrice(gross: '9.00'),
            quantity: 2,
        );
    }

    public function testThatImplementsInterfaces()
    {
        $item = $this->createItem();

        $this->assertInstanceOf(ResolvedItemInterface::class, $item);
        $this->assertInstanceOf(ItemInterface::class, $item);
    }

    public function testConstructorWithAllParameters()
    {
        $price = $this->createPrice(gross: '4.50');
        $total = $this->createPrice(gross: '13.50');
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'));
        $purchasable = new stdClass();
        $image = new HtmlString('<img src="/images/pen.jpg" alt="Pen">');
        $shipping = new Shipping(required: false);
        $payment = new Payment(required: false);
        $messages = new Messages();

        $item = new ResolvedItem(
            id: '1',
            cart: 'product',
            title: 'Pen',
            price: $price,
            total: $total,
            quantity: 3,
            attributes: $attributes,
            key: 'gift-1',
            purchasable: $purchasable,
            image: $image,
            orderable: false,
            updatable: false,
            removable: false,
            shipping: $shipping,
            payment: $payment,
            messages: $messages,
        );

        $this->assertSame('1', $item->id());
        $this->assertSame('product', $item->cart());
        $this->assertSame('Pen', $item->title());
        $this->assertSame($price, $item->price());
        $this->assertSame($total, $item->total());
        $this->assertSame(3, $item->quantity());
        $this->assertSame($attributes, $item->attributes());
        $this->assertSame('gift-1', $item->key());
        $this->assertSame($purchasable, $item->purchasable());
        $this->assertSame($image, $item->image());
        $this->assertFalse($item->orderable());
        $this->assertFalse($item->updatable());
        $this->assertFalse($item->removable());
        $this->assertSame($shipping, $item->shipping());
        $this->assertSame($payment, $item->payment());
        $this->assertSame($messages, $item->messages());
    }

    public function testDefaultValues()
    {
        $item = new ResolvedItem(
            id: '1',
            cart: 'product',
            title: 'Pen',
            price: $this->createPrice(),
            total: $this->createPrice(),
        );

        $this->assertSame(1, $item->quantity());
        $this->assertInstanceOf(ItemAttributesInterface::class, $item->attributes());
        $this->assertTrue($item->attributes()->empty());
        $this->assertSame('product-1', $item->key());
        $this->assertNull($item->purchasable());
        $this->assertNull($item->image());
        $this->assertTrue($item->orderable());
        $this->assertTrue($item->updatable());
        $this->assertTrue($item->removable());
        $this->assertInstanceOf(ShippingInterface::class, $item->shipping());
        $this->assertTrue($item->shipping()->required());
        $this->assertInstanceOf(PaymentInterface::class, $item->payment());
        $this->assertTrue($item->payment()->required());
        $this->assertInstanceOf(MessagesInterface::class, $item->messages());
        $this->assertFalse($item->messages()->has());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfQuantityIsZero()
    {
        // checked by the item:
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item quantity must be at least 1');

        new ResolvedItem(id: '1', cart: 'product', title: 'Pen', price: $this->createPrice(), total: $this->createPrice(), quantity: 0);
    }

    public function testFromItemMethod()
    {
        $attributes = new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red'));
        $item = new Item(id: '1', cart: 'product', quantity: 2, attributes: $attributes);
        $price = $this->createPrice(gross: '4.50');
        $total = $this->createPrice(gross: '9.00');

        $resolvedItem = ResolvedItem::fromItem(item: $item, title: 'Pen', price: $price, total: $total);

        $this->assertSame('1', $resolvedItem->id());
        $this->assertSame('product', $resolvedItem->cart());
        $this->assertSame(2, $resolvedItem->quantity());
        $this->assertSame($attributes, $resolvedItem->attributes());
        $this->assertSame($item->key(), $resolvedItem->key());
        $this->assertSame('Pen', $resolvedItem->title());
        $this->assertSame($price, $resolvedItem->price());
        $this->assertSame($total, $resolvedItem->total());
        // the defaults, set by the item cart:
        $this->assertNull($resolvedItem->purchasable());
        $this->assertTrue($resolvedItem->orderable());
    }

    public function testFromItemMethodKeepsKeyIfSet()
    {
        $item = new Item(id: '1', cart: 'product', key: 'gift-1');

        $resolvedItem = ResolvedItem::fromItem(item: $item, title: 'Pen', price: $this->createPrice(), total: $this->createPrice());

        $this->assertSame('gift-1', $resolvedItem->key());
    }

    public function testFromItemMethodBuildsKeyFromAttributesChangedLater()
    {
        // without a key set, the key follows the attributes, e.g. changed by the item cart:
        $item = new Item(id: '1', cart: 'product');
        $resolvedItem = ResolvedItem::fromItem(item: $item, title: 'Pen', price: $this->createPrice(), total: $this->createPrice())
            ->withAttributes(attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')));

        $this->assertNotSame('product-1', $resolvedItem->key());
        $this->assertStringStartsWith('product-1.a-', $resolvedItem->key());
    }

    public function testTitleMethod()
    {
        $this->assertSame('Pen', $this->createItem()->title());
    }

    public function testWithTitleMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $newItem = $item->withTitle(title: 'Red Pen');

        $this->assertNotSame($item, $newItem);
        $this->assertSame('Pen', $item->title());
        $this->assertSame('Red Pen', $newItem->title());
    }

    public function testPriceMethod()
    {
        $this->assertSame('4.50', $this->createItem()->price()->gross()->value());
    }

    public function testWithPriceMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $price = $this->createPrice(gross: '5.00');
        $newItem = $item->withPrice(price: $price);

        $this->assertNotSame($item, $newItem);
        $this->assertSame('4.50', $item->price()->gross()->value());
        $this->assertSame($price, $newItem->price());
    }

    public function testTotalMethod()
    {
        $this->assertSame('9.00', $this->createItem()->total()->gross()->value());
    }

    public function testWithTotalMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $total = $this->createPrice(gross: '10.00');
        $newItem = $item->withTotal(total: $total);

        $this->assertNotSame($item, $newItem);
        $this->assertSame('9.00', $item->total()->gross()->value());
        $this->assertSame($total, $newItem->total());
    }

    public function testWithTotalMethodDoesNotChangePriceOrQuantity()
    {
        // the total is set as it is, e.g. a licence added once only:
        $newItem = $this->createItem()->withTotal(total: $this->createPrice(gross: '4.50'));

        $this->assertSame('4.50', $newItem->price()->gross()->value());
        $this->assertSame(2, $newItem->quantity());
    }

    public function testPurchasableMethod()
    {
        $this->assertNull($this->createItem()->purchasable());
    }

    public function testWithPurchasableMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $purchasable = new stdClass();
        $newItem = $item->withPurchasable(purchasable: $purchasable);

        $this->assertNotSame($item, $newItem);
        $this->assertNull($item->purchasable());
        $this->assertSame($purchasable, $newItem->purchasable());
        $this->assertNull($newItem->withPurchasable(purchasable: null)->purchasable());
    }

    public function testImageMethod()
    {
        $this->assertNull($this->createItem()->image());
    }

    public function testWithImageMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $image = new HtmlString('<img src="/images/pen.jpg" alt="Pen">');
        $newItem = $item->withImage(image: $image);

        $this->assertNotSame($item, $newItem);
        $this->assertNull($item->image());
        $this->assertSame($image, $newItem->image());
        $this->assertNull($newItem->withImage(image: null)->image());
    }

    public function testOrderableMethod()
    {
        $this->assertTrue($this->createItem()->orderable());
    }

    public function testWithOrderableMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $newItem = $item->withOrderable(orderable: false);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->orderable());
        $this->assertFalse($newItem->orderable());
        $this->assertTrue($newItem->withOrderable(orderable: true)->orderable());
    }

    public function testUpdatableMethod()
    {
        $this->assertTrue($this->createItem()->updatable());
    }

    public function testWithUpdatableMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $newItem = $item->withUpdatable(updatable: false);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->updatable());
        $this->assertFalse($newItem->updatable());
        $this->assertTrue($newItem->withUpdatable(updatable: true)->updatable());
    }

    public function testRemovableMethod()
    {
        $this->assertTrue($this->createItem()->removable());
    }

    public function testWithRemovableMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $newItem = $item->withRemovable(removable: false);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->removable());
        $this->assertFalse($newItem->removable());
        $this->assertTrue($newItem->withRemovable(removable: true)->removable());
    }

    public function testShippingMethod()
    {
        $this->assertTrue($this->createItem()->shipping()->required());
    }

    public function testWithShippingMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $shipping = new Shipping(required: false);
        $newItem = $item->withShipping(shipping: $shipping);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->shipping()->required());
        $this->assertSame($shipping, $newItem->shipping());
    }

    public function testPaymentMethod()
    {
        $this->assertTrue($this->createItem()->payment()->required());
    }

    public function testWithPaymentMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $payment = new Payment(required: false);
        $newItem = $item->withPayment(payment: $payment);

        $this->assertNotSame($item, $newItem);
        $this->assertTrue($item->payment()->required());
        $this->assertSame($payment, $newItem->payment());
    }

    public function testMessagesMethod()
    {
        $this->assertFalse($this->createItem()->messages()->has());
    }

    public function testWithMessagesMethodReturnsNewInstance()
    {
        $item = $this->createItem();
        $messages = new Messages();
        $messages->add(level: 'notice', message: 'Only 2 left in stock.');
        $newItem = $item->withMessages(messages: $messages);

        $this->assertNotSame($item, $newItem);
        $this->assertFalse($item->messages()->has());
        $this->assertSame('Only 2 left in stock.', $newItem->messages()->first()?->message());
    }

    public function testMessagesAreClonedWithItem()
    {
        // the messages are mutable, so a new instance must not share them:
        $item = $this->createItem();
        $newItem = $item->withTitle(title: 'Red Pen');
        $newItem->messages()->add(level: 'notice', message: 'Only 2 left in stock.');

        $this->assertNotSame($item->messages(), $newItem->messages());
        $this->assertFalse($item->messages()->has());
        $this->assertTrue($newItem->messages()->has());
    }

    public function testItemMethodsKeepResolvedData()
    {
        // the methods of the item return a resolved item too:
        $item = $this->createItem()->withOrderable(orderable: false);
        $newItem = $item
            ->withQuantity(quantity: 3)
            ->withKey(key: 'gift-1')
            ->withAttributes(attributes: new ItemAttributes());

        $this->assertInstanceOf(ResolvedItem::class, $newItem);
        $this->assertSame(3, $newItem->quantity());
        $this->assertSame('gift-1', $newItem->key());
        $this->assertSame('Pen', $newItem->title());
        $this->assertFalse($newItem->orderable());
        // near miss, the total is not calculated by the quantity, the item cart sets it:
        $this->assertSame('9.00', $newItem->total()->gross()->value());
    }

    public function testToArrayMethodReturnsStoredDataOnly()
    {
        // the stored data of the item, resolved again when loaded:
        $item = $this->createItem();

        $this->assertSame(['id', 'cart', 'quantity', 'attributes'], array_keys($item->toArray()));
        $this->assertSame(new Item(id: '1', cart: 'product', quantity: 2)->toArray(), $item->toArray());
    }
}