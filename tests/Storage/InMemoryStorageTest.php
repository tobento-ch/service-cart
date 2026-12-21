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

namespace Tobento\Service\Cart\Test\Storage;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Clock\FrozenClock;

class InMemoryStorageTest extends TestCase
{
    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createStorage(null|int $lifetime = null, null|FrozenClock $clock = null): InMemoryStorage
    {
        return new InMemoryStorage(
            cartFactory: Factory::createCartFactory(),
            lifetime: $lifetime,
            clock: $clock ?? $this->createClock(),
        );
    }

    protected function createCart(string $id = 'a3f9c2'): CartInterface
    {
        return Factory::createCartFactory()->createCart(id: $id)->withAddedItem(new Item(id: '1', cart: 'product'));
    }

    public function testThatImplementsStorageInterface()
    {
        $this->assertInstanceOf(StorageInterface::class, $this->createStorage());
    }

    public function testDefaultValues()
    {
        $storage = new InMemoryStorage(cartFactory: Factory::createCartFactory());
        $storage->updateCart($this->createCart());

        $this->assertSame('inmemory', $storage->name());
        // no expiry:
        $this->assertSame('a3f9c2', $storage->fetchCart(id: 'a3f9c2')->id());
    }

    public function testConstructorWithName()
    {
        $this->assertSame('buy-now', new InMemoryStorage(cartFactory: Factory::createCartFactory(), name: 'buy-now')->name());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLifetimeIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart lifetime must not be negative');

        $this->createStorage(lifetime: -1);
    }

    public function testConstructorWithZeroLifetime()
    {
        // near miss of negative, expired after the second of its update:
        $clock = $this->createClock();
        $storage = $this->createStorage(lifetime: 0, clock: $clock);
        $storage->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $storage->fetchCart(id: 'a3f9c2')->id());

        $this->expectException(CartExpiredException::class);
        $storage->withClock($clock->modify('+1 second'))->fetchCart(id: 'a3f9c2');
    }

    public function testWithClockMethodReturnsNewInstanceWithStoredCarts()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart());
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        $this->assertSame('a3f9c2', $newStorage->fetchCart(id: 'a3f9c2')->id());
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createCart()->createdAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('inmemory', $this->createStorage()->name());
    }

    public function testFetchCartMethod()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart());

        $cart = $storage->fetchCart(id: 'a3f9c2');

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame(1, $cart->items()->count());
    }

    public function testFetchCartMethodReturnsNewInstance()
    {
        // created from the stored data, so a change is not stored without updateCart():
        $storage = $this->createStorage();
        $stored = $storage->updateCart($this->createCart());
        $storage->fetchCart(id: 'a3f9c2')->withAddedItem(new Item(id: '2', cart: 'product'));

        $this->assertNotSame($stored, $storage->fetchCart(id: 'a3f9c2'));
        $this->assertSame(1, $storage->fetchCart(id: 'a3f9c2')->items()->count());
    }

    public function testFetchCartMethodThrowsCartNotFoundException()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart());

        try {
            // near miss, another id:
            $storage->fetchCart(id: 'b7e1d4');
            $this->fail('No exception thrown');
        } catch (CartNotFoundException $e) {
            $this->assertSame('b7e1d4', $e->id());
        }
    }

    public function testFetchCartMethodThrowsCartExpiredExceptionAndDeletesCart()
    {
        $clock = $this->createClock();
        $storage = $this->createStorage(lifetime: 3600, clock: $clock);
        $storage->updateCart($this->createCart());
        $laterStorage = $storage->withClock($clock->modify('+2 hours'));

        try {
            $laterStorage->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartExpiredException $e) {
            $this->assertSame('a3f9c2', $e->id());
        }

        // deleted:
        $this->expectException(CartNotFoundException::class);
        $laterStorage->fetchCart(id: 'a3f9c2');
    }

    public function testFetchCartMethodWithinLifetime()
    {
        // near miss, exactly at the end of the lifetime:
        $clock = $this->createClock();
        $storage = $this->createStorage(lifetime: 3600, clock: $clock);
        $storage->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $storage->withClock($clock->modify('+1 hour'))->fetchCart(id: 'a3f9c2')->id());
    }

    public function testCreateCartMethod()
    {
        $storage = $this->createStorage();
        $cart = $storage->createCart();

        $this->assertSame(32, strlen($cart->id()));
        $this->assertSame('2026-03-01 12:00:00', $cart->createdAt()->format('Y-m-d H:i:s'));

        // not stored yet:
        $this->expectException(CartNotFoundException::class);
        $storage->fetchCart(id: $cart->id());
    }

    public function testCreateCartMethodCreatesRandomIds()
    {
        $storage = $this->createStorage();

        $this->assertNotSame($storage->createCart()->id(), $storage->createCart()->id());
    }

    public function testUpdateCartMethodStoresCart()
    {
        $storage = $this->createStorage();
        $cart = $storage->updateCart($this->createCart());

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame($cart->toArray(), $storage->fetchCart(id: 'a3f9c2')->toArray());
    }

    public function testUpdateCartMethodKeepsUpdatedAtIfUnchanged()
    {
        // e.g. only read, so the expiry is not extended:
        $clock = $this->createClock();
        $storage = $this->createStorage(clock: $clock);
        $storage->updateCart($this->createCart());
        $laterStorage = $storage->withClock($clock->modify('+1 hour'));

        $cart = $laterStorage->updateCart($laterStorage->fetchCart(id: 'a3f9c2'));

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodSetsUpdatedAtIfChanged()
    {
        $clock = $this->createClock();
        $storage = $this->createStorage(clock: $clock);
        $storage->updateCart($this->createCart());
        $laterStorage = $storage->withClock($clock->modify('+1 hour'));

        $cart = $laterStorage->updateCart($laterStorage->fetchCart(id: 'a3f9c2')->withAddedItem(new Item(id: '2', cart: 'product')));

        $this->assertSame('2026-03-01 13:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame(2, $laterStorage->fetchCart(id: 'a3f9c2')->items()->count());
    }

    public function testUpdateCartMethodStoresMultipleCarts()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart(id: 'a3f9c2'));
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $this->assertSame('a3f9c2', $storage->fetchCart(id: 'a3f9c2')->id());
        $this->assertSame('b7e1d4', $storage->fetchCart(id: 'b7e1d4')->id());
    }

    public function testDeleteCartMethod()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart(id: 'a3f9c2'));
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $storage->deleteCart($this->createCart(id: 'a3f9c2'));

        // the other cart is kept:
        $this->assertSame('b7e1d4', $storage->fetchCart(id: 'b7e1d4')->id());

        $this->expectException(CartNotFoundException::class);
        $storage->fetchCart(id: 'a3f9c2');
    }

    public function testDeleteCartMethodWithCartNotStored()
    {
        $storage = $this->createStorage();
        $storage->deleteCart($this->createCart());

        $this->expectException(CartNotFoundException::class);
        $storage->fetchCart(id: 'a3f9c2');
    }
}