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
use Tobento\Service\Cart\Storage\SessionStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Session\Session;
use Tobento\Service\Session\SessionInterface;

class SessionStorageTest extends TestCase
{
    protected function setUp(): void
    {
        // the session data is in $_SESSION, shared by all session instances, so each test starts empty:
        $_SESSION = [];
    }

    protected function createSession(): SessionInterface
    {
        return new Session(
            name: 'sess',
            maxlifetime: 1800,
            cookiePath: '/',
            cookieDomain: '',
            cookieSamesite: 'Strict',
            secure: true,
            httpOnly: true,
            saveHandler: null,
        );
    }

    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createStorage(
        null|SessionInterface $session = null,
        null|int $lifetime = null,
        null|FrozenClock $clock = null,
    ): SessionStorage {
        return new SessionStorage(
            session: $session ?? $this->createSession(),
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
        $session = $this->createSession();
        $storage = new SessionStorage(session: $session, cartFactory: Factory::createCartFactory());
        $storage->updateCart($this->createCart());

        $this->assertSame('session', $storage->name());
        // stored under the key '_carts', by the cart id:
        $this->assertSame(['a3f9c2'], array_keys($session->get('_carts')));
    }

    public function testConstructorWithKeyAndName()
    {
        $session = $this->createSession();
        $storage = new SessionStorage(
            session: $session,
            cartFactory: Factory::createCartFactory(),
            key: 'shop_carts',
            name: 'shop-session',
        );

        $storage->updateCart($this->createCart());

        $this->assertSame('shop-session', $storage->name());
        $this->assertSame(['a3f9c2'], array_keys($session->get('shop_carts')));
        $this->assertNull($session->get('_carts'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLifetimeIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart lifetime must not be negative');

        $this->createStorage(lifetime: -1);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart session key must not be empty');

        new SessionStorage(session: $this->createSession(), cartFactory: Factory::createCartFactory(), key: ' ');
    }

    public function testWithClockMethodReturnsNewInstance()
    {
        $session = $this->createSession();
        $storage = $this->createStorage(session: $session);
        $storage->updateCart($this->createCart());
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        // the same session:
        $this->assertSame('a3f9c2', $newStorage->fetchCart(id: 'a3f9c2')->id());
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createCart()->createdAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('session', $this->createStorage()->name());
    }

    public function testFetchCartMethod()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart());

        $cart = $storage->fetchCart(id: 'a3f9c2');

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame(1, $cart->items()->count());
    }

    public function testFetchCartMethodOfSameSessionInNextStorage()
    {
        // e.g. the next request with the same session:
        $session = $this->createSession();
        $this->createStorage(session: $session)->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $this->createStorage(session: $session)->fetchCart(id: 'a3f9c2')->id());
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

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfSessionDataIsInvalid()
    {
        foreach (['carts', ['a3f9c2' => 'cart']] as $value) {
            $session = $this->createSession();
            $session->set('_carts', $value);

            try {
                $this->createStorage(session: $session)->fetchCart(id: 'a3f9c2');
                $this->fail('No exception thrown');
            } catch (CartNotFoundException $e) {
                $this->assertNull($e->getPrevious());
            }
        }
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfCartDataIsInvalid()
    {
        // with the cause:
        $session = $this->createSession();
        $session->set('_carts', ['a3f9c2' => ['id' => 'a3f9c2', 'created_at' => 'not a date']]);

        try {
            $this->createStorage(session: $session)->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartNotFoundException $e) {
            $this->assertNotNull($e->getPrevious());
        }
    }

    public function testFetchCartMethodThrowsCartExpiredExceptionAndDeletesCart()
    {
        $clock = $this->createClock();
        $session = $this->createSession();
        $this->createStorage(session: $session, lifetime: 3600, clock: $clock->modify('-2 hours'))->updateCart($this->createCart());

        try {
            $this->createStorage(session: $session, lifetime: 3600, clock: $clock)->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartExpiredException $e) {
            $this->assertSame('a3f9c2', $e->id());
        }

        // deleted:
        $this->assertSame([], $session->get('_carts'));
    }

    public function testFetchCartMethodWithinLifetime()
    {
        // near miss, exactly at the end of the lifetime:
        $clock = $this->createClock();
        $session = $this->createSession();
        $this->createStorage(session: $session, lifetime: 3600, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $this->createStorage(session: $session, lifetime: 3600, clock: $clock)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testFetchCartMethodWithoutLifetimeAsLongAsSession()
    {
        $clock = $this->createClock();
        $session = $this->createSession();
        $this->createStorage(session: $session, clock: $clock->modify('-400 days'))->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $this->createStorage(session: $session, clock: $clock)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testCreateCartMethod()
    {
        $session = $this->createSession();
        $cart = $this->createStorage(session: $session)->createCart();

        $this->assertSame(32, strlen($cart->id()));
        $this->assertSame('2026-03-01 12:00:00', $cart->createdAt()->format('Y-m-d H:i:s'));
        // not stored yet:
        $this->assertNull($session->get('_carts'));
    }

    public function testCreateCartMethodCreatesRandomIds()
    {
        $storage = $this->createStorage();

        $this->assertNotSame($storage->createCart()->id(), $storage->createCart()->id());
    }

    public function testUpdateCartMethodStoresCart()
    {
        $session = $this->createSession();
        $cart = $this->createStorage(session: $session)->updateCart($this->createCart());

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame(['a3f9c2' => $cart->toArray()], $session->get('_carts'));
    }

    public function testUpdateCartMethodKeepsOtherSessionData()
    {
        $session = $this->createSession();
        $session->set('locale', 'de-CH');

        $this->createStorage(session: $session)->updateCart($this->createCart());

        $this->assertSame('de-CH', $session->get('locale'));
    }

    public function testUpdateCartMethodStoresMultipleCarts()
    {
        $session = $this->createSession();
        $storage = $this->createStorage(session: $session);
        $storage->updateCart($this->createCart(id: 'a3f9c2'));
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $this->assertSame(['a3f9c2', 'b7e1d4'], array_keys($session->get('_carts')));
    }

    public function testUpdateCartMethodKeepsUpdatedAtIfUnchanged()
    {
        // e.g. only read, so the expiry is not extended:
        $clock = $this->createClock();
        $session = $this->createSession();
        $this->createStorage(session: $session, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());
        $storage = $this->createStorage(session: $session, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2'));

        $this->assertSame('2026-03-01 11:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodSetsUpdatedAtIfChanged()
    {
        $clock = $this->createClock();
        $session = $this->createSession();
        $this->createStorage(session: $session, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());
        $storage = $this->createStorage(session: $session, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2')->withAddedItem(new Item(id: '2', cart: 'product')));

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame(2, $storage->fetchCart(id: 'a3f9c2')->items()->count());
    }

    public function testUpdateCartMethodReplacesInvalidSessionData()
    {
        $session = $this->createSession();
        $session->set('_carts', 'carts');

        $this->createStorage(session: $session)->updateCart($this->createCart());

        $this->assertSame(['a3f9c2'], array_keys($session->get('_carts')));
    }

    public function testDeleteCartMethod()
    {
        $session = $this->createSession();
        $storage = $this->createStorage(session: $session);
        $storage->updateCart($this->createCart(id: 'a3f9c2'));
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $storage->deleteCart($this->createCart(id: 'a3f9c2'));

        // the other cart is kept:
        $this->assertSame(['b7e1d4'], array_keys($session->get('_carts')));
    }

    public function testDeleteCartMethodWithCartNotStored()
    {
        $session = $this->createSession();
        $storage = $this->createStorage(session: $session);
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $storage->deleteCart($this->createCart(id: 'a3f9c2'));

        $this->assertSame(['b7e1d4'], array_keys($session->get('_carts')));
    }
}