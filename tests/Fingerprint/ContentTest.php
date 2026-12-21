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

namespace Tobento\Service\Cart\Test\Fingerprint;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Fingerprint\Content;
use Tobento\Service\Cart\Fingerprint\FingerprintInterface;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Total\Total;

class ContentTest extends TestCase
{
    public function testThatImplementsFingerprintInterface()
    {
        $this->assertInstanceOf(FingerprintInterface::class, new Content());
    }

    public function testFingerprintMethodReturnsSha256Hash()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2');

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', new Content()->fingerprint(cart: $cart));
    }

    public function testFingerprintMethodReturnsSameFingerprintForSameContent()
    {
        $cartFactory = Factory::createCartFactory();
        $cart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));
        $sameCart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $this->assertSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $sameCart));
    }

    public function testFingerprintMethodIgnoresIdUserIdDatesAndMessages()
    {
        $cartFactory = Factory::createCartFactory();
        $cart = $cartFactory->createCart(
            id: 'a3f9c2',
            userId: 5,
            createdAt: new DateTimeImmutable('2026-03-01 12:00:00'),
            updatedAt: new DateTimeImmutable('2026-03-01 12:00:00'),
        )->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

        $otherCart = $cartFactory->createCart(
            id: 'b7e1d4',
            userId: null,
            createdAt: new DateTimeImmutable('2026-03-05 08:00:00'),
            updatedAt: new DateTimeImmutable('2026-03-06 09:00:00'),
        )->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2))
            ->withMessage(level: 'notice', message: 'Your cart was updated.');

        $this->assertSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $otherCart));
    }

    public function testFingerprintMethodChangesIfItemIsAdded()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));
        $changedCart = $cart->withAddedItem(item: new Item(id: '2', cart: 'product', quantity: 1));

        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $changedCart));
    }

    public function testFingerprintMethodChangesIfQuantityChanges()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));
        $changedCart = $cart->withUpdatedItem(item: $cart->addedItems()->get(key: 'product-1')->withQuantity(quantity: 3));

        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $changedCart));
    }

    public function testFingerprintMethodChangesIfStoredAttributeChanges()
    {
        $cartFactory = Factory::createCartFactory();
        $cart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(
            id: '1',
            cart: 'product',
            attributes: new ItemAttributes(new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday')),
        ));
        $changedCart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(
            id: '1',
            cart: 'product',
            attributes: new ItemAttributes(new ItemAttribute(type: 'input', key: 'text', value: 'Congratulations')),
        ));

        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $changedCart));
    }

    public function testFingerprintMethodChangesIfItemTotalChanges()
    {
        $priceFactory = Factory::createPriceFactory();
        $item = new Item(id: '1', cart: 'product', quantity: 2);
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2')->withAddedItem(item: $item);

        // e.g. a discount by a modifier, the stored items stay the same:
        $discountedCart = Factory::createCartFactory(modifiers: new Modifiers(new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withItems(
                items: $cart->items()->withItem(item: $cart->items()->get(key: 'product-1')->withTotal(total: $priceFactory->createPrice(gross: '8.00'))),
            ),
        )))->createCart(id: 'a3f9c2')->withAddedItem(item: $item);

        $this->assertSame($cart->addedItems()->toArray(), $discountedCart->addedItems()->toArray());
        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $discountedCart));
    }

    public function testFingerprintMethodChangesIfTotalIsAdded()
    {
        $priceFactory = Factory::createPriceFactory();
        $item = new Item(id: '1', cart: 'product', quantity: 2);
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2')->withAddedItem(item: $item);

        $cartWithShipping = Factory::createCartFactory(modifiers: new Modifiers(new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(
                totals: $cart->totals()->withTotal(total: new Total(key: 'shipping', title: 'Shipping', price: $priceFactory->createPrice(gross: '7.00'))),
            ),
        )))->createCart(id: 'a3f9c2')->withAddedItem(item: $item);

        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $cartWithShipping));
    }

    public function testFingerprintMethodChangesIfDataChanges()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['shipping_method' => 'post']);
        $changedCart = $cart->withData(key: 'shipping_method', value: 'pickup');

        $this->assertNotSame(new Content()->fingerprint(cart: $cart), new Content()->fingerprint(cart: $changedCart));
    }
}