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

namespace Tobento\Service\Cart\Test\Token;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Token\CartTokenRepository;
use Tobento\Service\Cart\Token\CartTokenRepositoryInterface;
use Tobento\Service\Repository\RepositoryInterface;
use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Storage\InMemoryStorage;
use Tobento\Service\Storage\StorageInterface;
use Tobento\Service\Storage\Tables\Tables;

class CartTokenRepositoryTest extends TestCase
{
    protected function createStorage(): StorageInterface
    {
        return new InMemoryStorage(
            items: [],
            tables: new Tables()->add(table: 'cart_tokens', columns: ['id', 'cart_id', 'token', 'expires_at'], primaryKey: 'id'),
        );
    }

    protected function createRepository(null|StorageInterface $storage = null): CartTokenRepository
    {
        return new CartTokenRepository(storage: $storage ?? $this->createStorage(), table: 'cart_tokens');
    }

    /**
     * Returns the attributes of a token, see CartToken::jsonSerialize().
     *
     * @return array<string, mixed>
     */
    protected function createAttributes(string $id = 'token-1', string $cartId = 'a3f9c2', null|string $expiresAt = '2026-04-01 12:00:00 UTC'): array
    {
        return [
            'id' => $id,
            'cart_id' => $cartId,
            'token' => ['id' => 'hash', 'cartId' => $cartId, 'issuedBy' => 'repository', 'issuedAt' => 1772366400, 'expiresAt' => null],
            'expires_at' => $expiresAt,
        ];
    }

    public function testThatImplementsInterfaces()
    {
        $repository = $this->createRepository();

        $this->assertInstanceOf(CartTokenRepositoryInterface::class, $repository);
        $this->assertInstanceOf(RepositoryInterface::class, $repository);
    }

    public function testColumns()
    {
        $columns = $this->createRepository()->columns();

        $this->assertSame(['id', 'cart_id', 'token', 'expires_at'], array_keys($columns->all()));
        $this->assertTrue($columns->get(name: 'id')?->getType()->isPrimary());
        $this->assertInstanceOf(Column\Json::class, $columns->get(name: 'token'));
        $this->assertInstanceOf(Column\Datetime::class, $columns->get(name: 'expires_at'));
        $this->assertSame('timestamp', $columns->get(name: 'expires_at')?->getType()->type());
        $this->assertTrue($columns->get(name: 'expires_at')?->getType()->get('nullable'));
    }

    public function testColumnsAreIndexedForQueries()
    {
        // e.g. to delete the tokens of a cart and the expired tokens:
        $columns = $this->createRepository()->columns();

        $this->assertSame(['name' => 'cart_id', 'column' => 'cart_id'], $columns->get(name: 'cart_id')?->getType()->get('index'));
        $this->assertSame(['name' => 'expires_at', 'column' => 'expires_at'], $columns->get(name: 'expires_at')?->getType()->get('index'));
    }

    public function testCreateAndFindToken()
    {
        $repository = $this->createRepository();
        $repository->create(attributes: $this->createAttributes());

        $item = $repository->findById(id: 'token-1');

        $this->assertSame('a3f9c2', $item?->get('cart_id'));
        // the token as JSON, read as array:
        $this->assertSame($this->createAttributes()['token'], $item?->get('token'));
    }

    public function testTokenIsStoredAsJson()
    {
        $storage = $this->createStorage();
        $this->createRepository(storage: $storage)->create(attributes: $this->createAttributes());

        $this->assertSame(json_encode($this->createAttributes()['token']), $storage->table('cart_tokens')->first()?->get('token'));
    }

    public function testExpiresAtIsStoredAsTimestamp()
    {
        // for the expiry, compared as a number:
        $storage = $this->createStorage();
        $this->createRepository(storage: $storage)->create(attributes: $this->createAttributes());

        $this->assertSame(1775044800, $storage->table('cart_tokens')->first()?->get('expires_at'));
    }

    public function testExpiresAtIsNullable()
    {
        // a token without expiry:
        $storage = $this->createStorage();
        $this->createRepository(storage: $storage)->create(attributes: $this->createAttributes(expiresAt: null));

        $this->assertNull($storage->table('cart_tokens')->first()?->get('expires_at'));
    }

    public function testDeleteTokensOfCart()
    {
        // e.g. when the cart is deleted:
        $repository = $this->createRepository();
        $repository->create(attributes: $this->createAttributes(id: 'token-1', cartId: 'a3f9c2'));
        $repository->create(attributes: $this->createAttributes(id: 'token-2', cartId: 'a3f9c2'));
        $repository->create(attributes: $this->createAttributes(id: 'token-3', cartId: 'b7e1d4'));

        $repository->delete(where: ['cart_id' => 'a3f9c2']);

        $this->assertSame(1, count($repository->findAll()));
        $this->assertNotNull($repository->findById(id: 'token-3'));
    }
}