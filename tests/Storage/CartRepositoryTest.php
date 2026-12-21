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

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Storage\CartRepository;
use Tobento\Service\Cart\Storage\CartRepositoryInterface;
use Tobento\Service\Repository\RepositoryInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\Storage\StorageInterface;
use Tobento\Service\Storage\Tables\Tables;

class CartRepositoryTest extends TestCase
{
    protected function createStorage(array $columns = ['id', 'user_id', 'cart', 'updated_at']): StorageInterface
    {
        return new InMemoryStorage(
            items: [],
            tables: new Tables()->add(table: 'carts', columns: $columns, primaryKey: 'id'),
        );
    }

    protected function createRepository(): CartRepository
    {
        return new CartRepository(storage: $this->createStorage(), table: 'carts');
    }

    public function testThatImplementsInterfaces()
    {
        $repository = $this->createRepository();

        $this->assertInstanceOf(CartRepositoryInterface::class, $repository);
        $this->assertInstanceOf(RepositoryInterface::class, $repository);
    }

    public function testColumns()
    {
        $columns = $this->createRepository()->columns();

        $this->assertSame(['id', 'user_id', 'cart', 'updated_at'], array_keys($columns->all()));
        $this->assertTrue($columns->get(name: 'id')?->getType()->isPrimary());
        $this->assertInstanceOf(Column\Json::class, $columns->get(name: 'cart'));
        $this->assertInstanceOf(Column\Datetime::class, $columns->get(name: 'updated_at'));
        $this->assertSame('timestamp', $columns->get(name: 'updated_at')?->getType()->type());
    }

    public function testUserIdColumnIsNullableAndIndexed()
    {
        // e.g. to find the cart of a user:
        $type = $this->createRepository()->columns()->get(name: 'user_id')?->getType();

        $this->assertTrue($type?->get('nullable'));
        $this->assertSame(['name' => 'user_id', 'column' => 'user_id'], $type?->get('index'));
    }

    public function testUpdatedAtColumnIsIndexed()
    {
        // e.g. to delete the expired carts:
        $type = $this->createRepository()->columns()->get(name: 'updated_at')?->getType();

        $this->assertSame(['name' => 'updated_at', 'column' => 'updated_at'], $type?->get('index'));
        $this->assertSame('timestamp', $type?->type());
    }

    public function testCreateAndFindCart()
    {
        $repository = $this->createRepository();

        $repository->create(attributes: [
            'id' => 'a3f9c2',
            'user_id' => null,
            'cart' => ['id' => 'a3f9c2', 'items' => [['id' => '1', 'cart' => 'product', 'quantity' => 2]]],
            'updated_at' => '2026-03-01 12:00:00',
        ]);

        $item = $repository->findById(id: 'a3f9c2');

        $this->assertNull($item?->get('user_id'));
        // the cart as JSON, read as array:
        $this->assertSame(['id' => 'a3f9c2', 'items' => [['id' => '1', 'cart' => 'product', 'quantity' => 2]]], $item?->get('cart'));
    }

    public function testCartIsStoredAsJson()
    {
        $storage = $this->createStorage();
        $repository = new CartRepository(storage: $storage, table: 'carts');

        $repository->create(attributes: ['id' => 'a3f9c2', 'cart' => ['id' => 'a3f9c2'], 'updated_at' => '2026-03-01 12:00:00']);

        $this->assertSame('{"id":"a3f9c2"}', $storage->table('carts')->first()?->get('cart'));
    }

    public function testUpdatedAtIsStoredAsTimestamp()
    {
        // for the expiry, compared as a number:
        $storage = $this->createStorage();
        $repository = new CartRepository(storage: $storage, table: 'carts');

        $repository->create(attributes: ['id' => 'a3f9c2', 'cart' => [], 'updated_at' => '2026-03-01 12:00:00 UTC']);

        $this->assertSame(1772366400, $storage->table('carts')->first()?->get('updated_at'));
    }

    public function testUserIdAsIntOrString()
    {
        // read as a string from the text column, the cart keeps its own user id in its JSON:
        $repository = $this->createRepository();
        $repository->create(attributes: ['id' => 'a', 'user_id' => 5, 'cart' => [], 'updated_at' => '2026-03-01 12:00:00']);
        $repository->create(attributes: ['id' => 'b', 'user_id' => 'u-7', 'cart' => [], 'updated_at' => '2026-03-01 12:00:00']);

        $this->assertSame('5', $repository->findById(id: 'a')?->get('user_id'));
        $this->assertSame('u-7', $repository->findById(id: 'b')?->get('user_id'));
    }

    public function testFindCartsOfUser()
    {
        $repository = $this->createRepository();
        $repository->create(attributes: ['id' => 'a', 'user_id' => 5, 'cart' => [], 'updated_at' => '2026-03-01 12:00:00']);
        $repository->create(attributes: ['id' => 'b', 'user_id' => 6, 'cart' => [], 'updated_at' => '2026-03-01 12:00:00']);
        $repository->create(attributes: ['id' => 'c', 'user_id' => null, 'cart' => [], 'updated_at' => '2026-03-01 12:00:00']);

        $this->assertSame(1, count($repository->findAll(where: ['user_id' => 5])));
    }

    public function testExtendedWithColumns()
    {
        // e.g. an email for abandoned carts:
        $repository = new class(storage: $this->createStorage(columns: ['id', 'user_id', 'cart', 'updated_at', 'email']), table: 'carts') extends CartRepository {
            protected function configureColumns(): iterable|ColumnsInterface
            {
                return [...parent::configureColumns(), new Column\Text('email')];
            }
        };

        $repository->create(attributes: ['id' => 'a3f9c2', 'cart' => [], 'updated_at' => '2026-03-01 12:00:00', 'email' => 'customer@example.com']);

        $this->assertSame(['id', 'user_id', 'cart', 'updated_at', 'email'], array_keys($repository->columns()->all()));
        $this->assertSame('customer@example.com', $repository->findById(id: 'a3f9c2')?->get('email'));
    }
}