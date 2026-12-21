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
use Tobento\Service\Cart\Storage\CanDeleteExpiredCarts;
use Tobento\Service\Cart\Storage\CartRepository;
use Tobento\Service\Cart\Storage\RepositoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Storage\InMemoryStorage as DatabaseStorage;
use Tobento\Service\Storage\StorageInterface as DatabaseStorageInterface;
use Tobento\Service\Storage\Tables\Tables;

class RepositoryStorageTest extends TestCase
{
    protected function createDatabaseStorage(): DatabaseStorageInterface
    {
        return new DatabaseStorage(
            items: [],
            tables: new Tables()->add(table: 'carts', columns: ['id', 'user_id', 'cart', 'updated_at'], primaryKey: 'id'),
        );
    }

    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createStorage(
        null|DatabaseStorageInterface $databaseStorage = null,
        null|int $lifetime = null,
        null|FrozenClock $clock = null,
    ): RepositoryStorage {
        return new RepositoryStorage(
            repository: new CartRepository(storage: $databaseStorage ?? $this->createDatabaseStorage(), table: 'carts'),
            cartFactory: Factory::createCartFactory(),
            lifetime: $lifetime,
            clock: $clock ?? $this->createClock(),
        );
    }

    protected function createCart(string $id = 'a3f9c2', null|int|string $userId = null): CartInterface
    {
        return Factory::createCartFactory()->createCart(id: $id, userId: $userId)->withAddedItem(new Item(id: '1', cart: 'product'));
    }

    public function testThatImplementsInterfaces()
    {
        $storage = $this->createStorage();

        $this->assertInstanceOf(StorageInterface::class, $storage);
        $this->assertInstanceOf(CanDeleteExpiredCarts::class, $storage);
    }

    public function testDefaultValues()
    {
        $repository = new CartRepository(storage: $this->createDatabaseStorage(), table: 'carts');
        $storage = new RepositoryStorage(repository: $repository, cartFactory: Factory::createCartFactory());

        $this->assertSame('repository', $storage->name());
        $this->assertSame($repository, $storage->repository());
    }

    public function testConstructorWithName()
    {
        $storage = new RepositoryStorage(
            repository: new CartRepository(storage: $this->createDatabaseStorage(), table: 'carts'),
            cartFactory: Factory::createCartFactory(),
            name: 'database',
        );

        $this->assertSame('database', $storage->name());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLifetimeIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cart lifetime must not be negative');

        $this->createStorage(lifetime: -1);
    }

    public function testRepositoryMethod()
    {
        $this->assertInstanceOf(CartRepository::class, $this->createStorage()->repository());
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
        $this->assertSame('repository', $this->createStorage()->name());
    }

    public function testFetchCartMethod()
    {
        $storage = $this->createStorage();
        $storage->updateCart($this->createCart(userId: 5));

        $cart = $storage->fetchCart(id: 'a3f9c2');

        $this->assertSame('a3f9c2', $cart->id());
        $this->assertSame(1, $cart->items()->count());
        // from the cart JSON, an int as stored:
        $this->assertSame(5, $cart->userId());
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
            $this->assertNull($e->getPrevious());
        }
    }

    public function testFetchCartMethodThrowsCartNotFoundExceptionIfStoredDataIsInvalid()
    {
        // e.g. changed in the database, with the cause:
        $databaseStorage = $this->createDatabaseStorage();
        $databaseStorage->table('carts')->insert(['id' => 'a3f9c2', 'user_id' => null, 'cart' => '{"id":"a3f9c2","created_at":"not a date"}', 'updated_at' => 1772366400]);

        try {
            $this->createStorage(databaseStorage: $databaseStorage)->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartNotFoundException $e) {
            $this->assertNotNull($e->getPrevious());
        }
    }

    public function testFetchCartMethodThrowsCartExpiredExceptionAndDeletesCart()
    {
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock->modify('-2 hours'))->updateCart($this->createCart());
        $storage = $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock);

        try {
            $storage->fetchCart(id: 'a3f9c2');
            $this->fail('No exception thrown');
        } catch (CartExpiredException $e) {
            $this->assertSame('a3f9c2', $e->id());
        }

        // deleted:
        $this->assertNull($databaseStorage->table('carts')->where('id', '=', 'a3f9c2')->first());
    }

    public function testFetchCartMethodWithinLifetime()
    {
        // near miss, exactly at the end of the lifetime:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testFetchCartMethodWithoutLifetimeNeverExpires()
    {
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('-400 days'))->updateCart($this->createCart());

        $this->assertSame('a3f9c2', $this->createStorage(databaseStorage: $databaseStorage, clock: $clock)->fetchCart(id: 'a3f9c2')->id());
    }

    public function testCreateCartMethod()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $cart = $this->createStorage(databaseStorage: $databaseStorage)->createCart();

        $this->assertSame(32, strlen($cart->id()));
        $this->assertSame('2026-03-01 12:00:00', $cart->createdAt()->format('Y-m-d H:i:s'));
        // not stored yet:
        $this->assertSame(0, $databaseStorage->table('carts')->count());
    }

    public function testCreateCartMethodCreatesUniqueId()
    {
        // the first id is taken, so another one is created:
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage)->updateCart($this->createCart(id: 'taken'));

        $storage = new class(
            repository: new CartRepository(storage: $databaseStorage, table: 'carts'),
            cartFactory: Factory::createCartFactory(),
        ) extends RepositoryStorage {
            private array $hashes = ['taken', 'free'];

            protected function randomHash(int $length): string
            {
                return array_shift($this->hashes) ?? '';
            }
        };

        $this->assertSame('free', $storage->createCart()->id());
    }

    public function testUpdateCartMethodStoresCart()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $cart = $this->createStorage(databaseStorage: $databaseStorage)->updateCart($this->createCart(userId: 5));
        $row = $databaseStorage->table('carts')->first();

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
        $this->assertSame('a3f9c2', $row?->get('id'));
        $this->assertSame('5', $row?->get('user_id'));
        $this->assertSame(json_encode($cart), $row?->get('cart'));
        $this->assertSame($cart->updatedAt()->getTimestamp(), $row?->get('updated_at'));
    }

    public function testUpdateCartMethodStoresCartWithoutUserId()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage)->updateCart($this->createCart());

        $this->assertNull($databaseStorage->table('carts')->first()?->get('user_id'));
    }

    public function testUpdateCartMethodUpdatesStoredCart()
    {
        // one row per cart:
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $cart = $storage->updateCart($this->createCart());
        $storage->updateCart($cart->withAddedItem(new Item(id: '2', cart: 'product'))->withUserId(userId: 'u-7'));

        $this->assertSame(1, $databaseStorage->table('carts')->count());
        $this->assertSame(2, $storage->fetchCart(id: 'a3f9c2')->items()->count());
        $this->assertSame('u-7', $databaseStorage->table('carts')->first()?->get('user_id'));
    }

    public function testUpdateCartMethodKeepsUpdatedAtIfUnchanged()
    {
        // e.g. only read, so the expiry is not extended:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());
        $storage = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2'));

        $this->assertSame('2026-03-01 11:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testUpdateCartMethodSetsUpdatedAtIfChanged()
    {
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());
        $storage = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock);

        $cart = $storage->updateCart($storage->fetchCart(id: 'a3f9c2')->withAddedItem(new Item(id: '2', cart: 'product')));

        $this->assertSame('2026-03-01 12:00:00', $cart->updatedAt()->format('Y-m-d H:i:s'));
    }

    public function testDeleteCartMethod()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $storage->updateCart($this->createCart(id: 'a3f9c2'));
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $storage->deleteCart($this->createCart(id: 'a3f9c2'));

        // the other cart is kept:
        $this->assertSame(1, $databaseStorage->table('carts')->count());
        $this->assertSame('b7e1d4', $storage->fetchCart(id: 'b7e1d4')->id());
    }

    public function testDeleteCartMethodWithCartNotStored()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $storage->updateCart($this->createCart(id: 'b7e1d4'));

        $storage->deleteCart($this->createCart(id: 'a3f9c2'));

        $this->assertSame(1, $databaseStorage->table('carts')->count());
    }

    public function testDeleteExpiredCartsMethod()
    {
        // a cart updated 2 hours ago and one now, with a lifetime of 1 hour:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock->modify('-2 hours'))->updateCart($this->createCart(id: 'old'));
        $storage = $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock);
        $storage->updateCart($this->createCart(id: 'new'));

        $this->assertTrue($storage->deleteExpiredCarts());
        $this->assertSame(['new'], $databaseStorage->table('carts')->column('id')->all());
    }

    public function testDeleteExpiredCartsMethodKeepsCartAtEndOfLifetime()
    {
        // near miss, exactly at the end of the lifetime:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock->modify('-1 hour'))->updateCart($this->createCart());

        $this->assertTrue($this->createStorage(databaseStorage: $databaseStorage, lifetime: 3600, clock: $clock)->deleteExpiredCarts());
        $this->assertSame(1, $databaseStorage->table('carts')->count());
    }

    public function testDeleteExpiredCartsMethodWithoutLifetimeDeletesNone()
    {
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('-400 days'))->updateCart($this->createCart());

        $this->assertTrue($this->createStorage(databaseStorage: $databaseStorage, clock: $clock)->deleteExpiredCarts());
        $this->assertSame(1, $databaseStorage->table('carts')->count());
    }
}