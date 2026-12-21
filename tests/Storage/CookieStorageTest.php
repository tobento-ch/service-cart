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
use Tobento\Service\Cart\Exception\CartStorageException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Storage\CookieStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;

class CookieStorageTest extends TestCase
{
    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createCookies(): CookiesInterface
    {
        return new Cookies(new CookieFactory());
    }

    /**
     * Returns a storage with the specified incoming cookie values and outgoing cookies.
     *
     * @param array<string, string> $values
     */
    protected function createStorage(
        array $values = [],
        null|CookiesInterface $cookies = null,
        null|int $lifetime = null,
        null|FrozenClock $clock = null,
        int $maxBytes = 3000,
    ): CookieStorage {
        return new CookieStorage(
            values: new CookieValues($values),
            cookies: $cookies ?? $this->createCookies(),
            cartFactory: Factory::createCartFactory(),
            lifetime: $lifetime,
            clock: $clock ?? $this->createClock(),
            maxBytes: $maxBytes,
        );
    }

    /**
     * Returns the cookie values of a cart stored by a former request, e.g. to fetch it in the next request.
     *
     * @return array<string, string>
     */
    protected function storeCart(CartInterface $cart, null|FrozenClock $clock = null): array
    {
        $cookies = $this->createCookies();
        $this->createStorage(cookies: $cookies, clock: $clock)->updateCart($cart);

        return ['cart' => $cookies->get(name: 'cart')?->value() ?? ''];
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
        $cookies = $this->createCookies();
        $storage = new CookieStorage(
            values: new CookieValues([]),
            cookies: $cookies,
            cartFactory: Factory::createCartFactory(),
        );

        $this->assertSame('cookie', $storage->name());

        // the cookie 'cart' until the browser is closed:
        $storage->updateCart($storage->createCart());
        $this->assertNull($cookies->get(name: 'cart')?->lifetime());
    }

    public function testConstructorWithNameAndCookieName()
    {
        $cookies = $this->createCookies();
        $storage = new CookieStorage(
            values: new CookieValues([]),
            cookies: $cookies,
            cartFactory: Factory::createCartFactory(),
            lifetime: 3600,
            cookieName: 'basket',
            name: 'basket-cookie',
        );

        $storage->updateCart($storage->createCart());

        $this->assertSame('basket-cookie', $storage->name());
        $this->assertSame(3600, $cookies->get(name: 'basket')?->lifetime());
        $this->assertNull($cookies->get(name: 'cart'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLifetimeIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart lifetime must not be negative');

        $this->createStorage(lifetime: -1);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfCookieNameIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart cookie name must not be empty');

        new CookieStorage(values: new CookieValues([]), cookies: $this->createCookies(), cartFactory: Factory::createCartFactory(), cookieName: ' ');
    }

    public function testWithClockMethodReturnsNewInstance()
    {
        $storage = $this->createStorage();
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createCart()->createdAt()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-03-01 12:00:00', $storage->createCart()->createdAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('cookie', $this->createStorage()->name());
    }

    public function testFetchCartMethodReturnsCartOfCookie()
    {
        $cart = $this->createStorage(values: $this->storeCart($this->createCart()))->fetchCart(id: 'a3f9c2');

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame(1, $cart->items()->count());
    }

    public function testFetchCartMethodReturnsCartWrittenInSameRequest()
    {
        // the incoming cookie values are not changed:
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart());

        $this->assertSame(1, $storage->fetchCart(id: 'a3f9c2')->items()->count());
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfNoCookie()
    {
        $this->expectException(CartNotFoundException::class);

        $this->createStorage()->fetchCart(id: 'a3f9c2');
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfCookieHoldsAnotherCart()
    {
        // near miss, another id:
        $this->expectException(CartNotFoundException::class);

        $this->createStorage(values: $this->storeCart($this->createCart(id: 'b7e1d4')))->fetchCart(id: 'a3f9c2');
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfCookieIsInvalid()
    {
        foreach (['', 'not json', '"a3f9c2"', '[]'] as $value) {
            try {
                $this->createStorage(values: ['cart' => $value])->fetchCart(id: 'a3f9c2');
                $this->fail('No exception thrown for '.$value);
            } catch (CartNotFoundException $e) {
                $this->assertInstanceOf(CartStorageException::class, $e);
            }
        }
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfCartDataIsInvalid()
    {
        // e.g. a manipulated cookie, with the cause:
        try {
            $this->createStorage(values: ['cart' => '{"id":"a3f9c2","created_at":"not a date"}'])->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartNotFoundException $e) {
            $this->assertNotNull($e->getPrevious());
        }
    }

    public function testFetchCartMethodThrowsCartExpiredExceptionAndDeletesCart()
    {
        // updated 2 hours ago, with a lifetime of 1 hour:
        $values = $this->storeCart($this->createCart(), $this->createClock()->modify('-2 hours'));
        $cookies = $this->createCookies();

        try {
            $this->createStorage(values: $values, cookies: $cookies, lifetime: 3600)->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartExpiredException $e) {
            // the cookie is cleared:
            $this->assertSame('', $cookies->get(name: 'cart')?->value());
            $this->assertTrue(($cookies->get(name: 'cart')?->lifetime() ?? 0) < 0);
        }
    }

    public function testFetchCartMethodWithinLifetime()
    {
        // near miss, updated 59 minutes ago:
        $values = $this->storeCart($this->createCart(), $this->createClock()->modify('-59 minutes'));

        $this->assertSame('a3f9c2', $this->createStorage(values: $values, lifetime: 3600)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testFetchCartMethodWithoutLifetimeNeverExpires()
    {
        $values = $this->storeCart($this->createCart(), $this->createClock()->modify('-400 days'));

        $this->assertSame('a3f9c2', $this->createStorage(values: $values)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testCreateCartMethod()
    {
        $cookies = $this->createCookies();
        $cart = $this->createStorage(cookies: $cookies)->createCart();

        $this->assertSame(32, strlen($cart->id()));
        $this->assertSame('2026-03-01 12:00:00', $cart->createdAt()->format('Y-m-d H:i:s'));
        // not stored yet:
        $this->assertNull($cookies->get(name: 'cart'));
    }

    public function testCreateCartMethodCreatesRandomIds()
    {
        $storage = $this->createStorage();

        $this->assertNotSame($storage->createCart()->id(), $storage->createCart()->id());
    }

    public function testUpdateCartMethodStoresCartInCookie()
    {
        $cookies = $this->createCookies();
        $cart = $this->createStorage(cookies: $cookies, lifetime: 3600)->updateCart($this->createCart());
        $cookie = $cookies->get(name: 'cart');

        $this->assertSame(json_encode($cart), $cookie?->value());
        $this->assertSame(3600, $cookie?->lifetime());
    }

    public function testUpdateCartMethodSetsUpdatedAt()
    {
        $cart = $this->createStorage()->updateCart($this->createCart());

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodKeepsUpdatedAtIfUnchanged()
    {
        // e.g. only read in the next request, so the expiry is not extended:
        $clock = $this->createClock();
        $values = $this->storeCart($this->createCart(), $clock->modify('-1 hour'));
        $storage = $this->createStorage(values: $values, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2'));

        $this->assertSame('2026-03-01 11:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodSetsUpdatedAtIfChanged()
    {
        $clock = $this->createClock();
        $values = $this->storeCart($this->createCart(), $clock->modify('-1 hour'));
        $storage = $this->createStorage(values: $values, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2')->withAddedItem(new Item(id: '2', cart: 'product')));

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodTwiceInSameRequest()
    {
        // the cookie written before is replaced, the last cookie holds the newest cart:
        $cookies = $this->createCookies();
        $storage = $this->createStorage(cookies: $cookies);

        $cart = $storage->updateCart($this->createCart());
        $cart = $storage->updateCart($cart->withAddedItem(new Item(id: '2', cart: 'product')));

        $all = $cookies->name('cart')->all();
        $this->assertSame(json_encode($cart), end($all)?->value());
        $this->assertSame(2, $storage->fetchCart(id: 'a3f9c2')->items()->count());
    }

    public function testUpdateCartMethodThrowsCartStorageExceptionIfTooLarge()
    {
        $this->expectException(CartStorageException::class);
        $this->expectExceptionMessage('Cart [a3f9c2] is too large for a cookie (max 100 bytes)');

        $this->createStorage(maxBytes: 100)->updateCart($this->createCart());
    }

    public function testDeleteCartMethod()
    {
        $cookies = $this->createCookies();
        $storage = $this->createStorage(values: $this->storeCart($this->createCart()), cookies: $cookies);

        $storage->deleteCart($storage->fetchCart(id: 'a3f9c2'));

        // the cookie is cleared:
        $this->assertSame('', $cookies->get(name: 'cart')?->value());

        $this->expectException(CartNotFoundException::class);
        $storage->fetchCart(id: 'a3f9c2');
    }

    public function testDeleteCartMethodWrittenInSameRequest()
    {
        $storage = $this->createStorage();
        $cart = $storage->updateCart($this->createCart());
        $storage->deleteCart($cart);

        $this->expectException(CartNotFoundException::class);
        $storage->fetchCart(id: 'a3f9c2');
    }

    public function testDeleteCartMethodIgnoresAnotherCart()
    {
        // near miss, the cookie holds another cart:
        $cookies = $this->createCookies();
        $storage = $this->createStorage(values: $this->storeCart($this->createCart()), cookies: $cookies);

        $storage->deleteCart($this->createCart(id: 'b7e1d4'));

        $this->assertNull($cookies->get(name: 'cart'));
        $this->assertSame('a3f9c2', $storage->fetchCart(id: 'a3f9c2')->id());
    }
}