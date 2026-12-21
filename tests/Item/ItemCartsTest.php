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
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemCartsInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Test\Mock\ProductItemCart;

class ItemCartsTest extends TestCase
{
    public function testThatImplementsItemCartsInterface()
    {
        $this->assertInstanceOf(ItemCartsInterface::class, new ItemCarts());
    }

    public function testAddMethodAddsItemCart()
    {
        $itemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $itemCarts = new ItemCarts();
        $itemCarts->add(key: 'product', itemCart: $itemCart);

        $this->assertSame($itemCart, $itemCarts->get(key: 'product'));
    }

    public function testAddMethodReturnsSameInstance()
    {
        // mutable, as the item carts are set up once, e.g. in the container:
        $itemCarts = new ItemCarts();
        $newItemCarts = $itemCarts->add(key: 'product', itemCart: new ProductItemCart(priceFactory: Factory::createPriceFactory()));

        $this->assertSame($itemCarts, $newItemCarts);
    }

    public function testAddMethodReplacesItemCartWithSameKey()
    {
        $itemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $newItemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $itemCarts = new ItemCarts()
            ->add(key: 'product', itemCart: $itemCart)
            ->add(key: 'product', itemCart: $newItemCart);

        $this->assertSame($newItemCart, $itemCarts->get(key: 'product'));
    }

    public function testAddMethodWithMultipleKeys()
    {
        $itemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $licenceItemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $itemCarts = new ItemCarts()
            ->add(key: 'product', itemCart: $itemCart)
            ->add(key: 'licence', itemCart: $licenceItemCart);

        $this->assertSame($itemCart, $itemCarts->get(key: 'product'));
        $this->assertSame($licenceItemCart, $itemCarts->get(key: 'licence'));
    }

    public function testAddMethodWithNumericKey()
    {
        // a numeric string key becomes an int array key, but is still found by the string:
        $itemCart = new ProductItemCart(priceFactory: Factory::createPriceFactory());
        $itemCarts = new ItemCarts()->add(key: '1', itemCart: $itemCart);

        $this->assertTrue($itemCarts->has(key: '1'));
        $this->assertSame($itemCart, $itemCarts->get(key: '1'));
    }

    public function testAddMethodThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item cart key must not be empty');

        new ItemCarts()->add(key: '', itemCart: new ProductItemCart(priceFactory: Factory::createPriceFactory()));
    }

    public function testAddMethodThrowsInvalidArgumentExceptionIfKeyIsWhitespaceOnly()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Item cart key must not be empty');

        new ItemCarts()->add(key: '  ', itemCart: new ProductItemCart(priceFactory: Factory::createPriceFactory()));
    }

    public function testHasMethodReturnsTrue()
    {
        $this->assertTrue(Factory::createItemCarts()->has(key: 'product'));
    }

    public function testHasMethodReturnsFalse()
    {
        $itemCarts = Factory::createItemCarts();

        $this->assertFalse($itemCarts->has(key: 'licence'));
        // near misses, the key is case-sensitive and not trimmed:
        $this->assertFalse($itemCarts->has(key: 'Product'));
        $this->assertFalse($itemCarts->has(key: 'products'));
        $this->assertFalse($itemCarts->has(key: ' product'));
        $this->assertFalse($itemCarts->has(key: ''));
    }

    public function testHasMethodReturnsFalseIfEmpty()
    {
        $this->assertFalse(new ItemCarts()->has(key: 'product'));
    }

    public function testGetMethodReturnsItemCart()
    {
        $this->assertInstanceOf(ProductItemCart::class, Factory::createItemCarts()->get(key: 'product'));
    }

    public function testGetMethodReturnsNullIfNotExists()
    {
        $itemCarts = Factory::createItemCarts();

        $this->assertNull($itemCarts->get(key: 'licence'));
        // near miss, the key is case-sensitive:
        $this->assertNull($itemCarts->get(key: 'Product'));
    }

    public function testGetMethodReturnsNullIfEmpty()
    {
        $this->assertNull(new ItemCarts()->get(key: 'product'));
    }
}