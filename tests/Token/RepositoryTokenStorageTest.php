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

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Exception\InvalidTokenException;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Cart\Token\CanDeleteExpiredTokens;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CartTokenRepository;
use Tobento\Service\Cart\Token\RepositoryTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Storage\InMemoryStorage as DatabaseStorage;
use Tobento\Service\Storage\StorageInterface as DatabaseStorageInterface;
use Tobento\Service\Storage\Tables\Tables;

class RepositoryTokenStorageTest extends TestCase
{
    protected function createDatabaseStorage(): DatabaseStorageInterface
    {
        return new DatabaseStorage(
            items: [],
            tables: new Tables()->add(table: 'cart_tokens', columns: ['id', 'cart_id', 'token', 'expires_at'], primaryKey: 'id'),
        );
    }

    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createStorage(null|DatabaseStorageInterface $databaseStorage = null, null|FrozenClock $clock = null): RepositoryTokenStorage
    {
        return new RepositoryTokenStorage(
            repository: new CartTokenRepository(storage: $databaseStorage ?? $this->createDatabaseStorage(), table: 'cart_tokens'),
            clock: $clock ?? $this->createClock(),
        );
    }

    public function testThatImplementsInterfaces()
    {
        $storage = $this->createStorage();

        $this->assertInstanceOf(TokenStorageInterface::class, $storage);
        $this->assertInstanceOf(CanDeleteExpiredTokens::class, $storage);
    }

    public function testDefaultValues()
    {
        $repository = new CartTokenRepository(storage: $this->createDatabaseStorage(), table: 'cart_tokens');
        $storage = new RepositoryTokenStorage(repository: $repository);

        $this->assertSame('repository', $storage->name());
        $this->assertSame($repository, $storage->repository());
    }

    public function testConstructorWithName()
    {
        $storage = new RepositoryTokenStorage(
            repository: new CartTokenRepository(storage: $this->createDatabaseStorage(), table: 'cart_tokens'),
            name: 'database',
        );

        $this->assertSame('database', $storage->name());
    }

    public function testRepositoryMethod()
    {
        $this->assertInstanceOf(CartTokenRepository::class, $this->createStorage()->repository());
    }

    public function testWithClockMethodReturnsNewInstance()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $token = $storage->createToken(cartId: 'a3f9c2');
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        // the same repository:
        $this->assertSame('a3f9c2', $newStorage->fetchToken(id: $token->id())->cartId());
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createToken(cartId: 'b7e1d4')->issuedAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('repository', $this->createStorage()->name());
    }

    public function testFetchTokenMethod()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2', expiresAt: new DateTimeImmutable('2026-04-01 12:00:00'));

        $fetched = $storage->fetchToken(id: $token->id());

        // with the id of the visitor, not the stored hash:
        $this->assertSame($token->id(), $fetched->id());
        $this->assertSame('a3f9c2', $fetched->cartId());
        $this->assertSame(RepositoryTokenStorage::class, $fetched->issuedBy());
        $this->assertSame($token->issuedAt()->getTimestamp(), $fetched->issuedAt()->getTimestamp());
        $this->assertSame($token->expiresAt()?->getTimestamp(), $fetched->expiresAt()?->getTimestamp());
    }

    public function testFetchTokenMethodThrowsTokenNotFoundExceptionIfIdIsInvalid()
    {
        // without the item id:
        foreach (['', 'token', '1234'] as $id) {
            try {
                $this->createStorage()->fetchToken(id: $id);
                $this->fail('No exception thrown for '.$id);
            } catch (TokenNotFoundException $e) {
                $this->assertSame('Invalid id', $e->getMessage());
            }
        }
    }

    public function testFetchTokenMethodThrowsTokenNotFoundExceptionIfNotStored()
    {
        $this->expectException(TokenNotFoundException::class);
        $this->expectExceptionMessage('Data not found');

        $this->createStorage()->fetchToken(id: 'unknown:secret');
    }

    public function testFetchTokenMethodThrowsInvalidTokenExceptionIfSecretIsWrong()
    {
        // near miss, the item id is right, the secret is not:
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        [$itemId, $secret] = explode(':', $token->id(), 2);

        foreach ([$itemId.':wrong', $itemId.':', $itemId.':'.strtoupper($secret)] as $id) {
            try {
                $storage->fetchToken(id: $id);
                $this->fail('No exception thrown for '.$id);
            } catch (InvalidTokenException $e) {
                $this->assertSame('Invalid token id', $e->getMessage());
            }
        }
    }

    public function testFetchTokenMethodThrowsInvalidTokenExceptionIfStoredDataIsInvalid()
    {
        // e.g. changed in the database, with the cause:
        $databaseStorage = $this->createDatabaseStorage();
        $databaseStorage->table('cart_tokens')->insert(['id' => 'item', 'cart_id' => 'a3f9c2', 'token' => '{"id":"hash"}', 'expires_at' => null]);

        try {
            $this->createStorage(databaseStorage: $databaseStorage)->fetchToken(id: 'item:secret');
            $this->fail('No exception thrown');
        } catch (InvalidTokenException $e) {
            $this->assertSame('Unable to create token', $e->getMessage());
            $this->assertNotNull($e->getPrevious());
        }
    }

    public function testFetchTokenMethodThrowsTokenExpiredExceptionAndDeletesToken()
    {
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $token = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock)->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));

        try {
            $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('+2 hours'))->fetchToken(id: $token->id());
            $this->fail('No exception thrown');
        } catch (TokenExpiredException $e) {
            // with the token of the visitor, to remove it:
            $this->assertSame($token->id(), $e->token()?->id());
        }

        $this->assertSame(0, $databaseStorage->table('cart_tokens')->count());
    }

    public function testFetchTokenMethodAtExpiry()
    {
        // near miss, exactly at the expiry:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $token = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock)->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));

        $this->assertSame('a3f9c2', $this->createStorage(databaseStorage: $databaseStorage, clock: $clock->modify('+1 hour'))->fetchToken(id: $token->id())->cartId());
    }

    public function testCreateTokenMethod()
    {
        $token = $this->createStorage()->createToken(cartId: 'a3f9c2');

        $this->assertInstanceOf(CartToken::class, $token);
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame(RepositoryTokenStorage::class, $token->issuedBy());
        $this->assertSame('2026-03-01 12:00:00', $token->issuedAt()->format('Y-m-d H:i:s'));
        $this->assertNull($token->expiresAt());
    }

    public function testCreateTokenMethodIdIsItemIdAndSecret()
    {
        // 64 characters item id, 128 characters secret:
        [$itemId, $secret] = explode(':', $this->createStorage()->createToken(cartId: 'a3f9c2')->id(), 2);

        $this->assertSame(64, strlen($itemId));
        $this->assertSame(128, strlen($secret));
    }

    public function testCreateTokenMethodStoresHashOfSecretOnly()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $token = $this->createStorage(databaseStorage: $databaseStorage)->createToken(cartId: 'a3f9c2', expiresAt: new DateTimeImmutable('2026-04-01 12:00:00 UTC'));
        [$itemId, $secret] = explode(':', $token->id(), 2);
        $row = $databaseStorage->table('cart_tokens')->first();

        $this->assertSame($itemId, $row?->get('id'));
        $this->assertSame('a3f9c2', $row?->get('cart_id'));
        $this->assertSame(1775044800, $row?->get('expires_at'));
        // the secret is not stored:
        $this->assertStringNotContainsString($secret, $row?->get('token') ?? '');
        $this->assertSame(hash('sha512', $secret), json_decode($row?->get('token') ?? '', true)['id'] ?? null);
    }

    public function testCreateTokenMethodWithDates()
    {
        $issuedAt = new DateTimeImmutable('2026-02-01 12:00:00');
        $expiresAt = new DateTimeImmutable('2026-04-01 12:00:00');

        $token = $this->createStorage()->createToken(cartId: 'a3f9c2', issuedAt: $issuedAt, expiresAt: $expiresAt);

        $this->assertSame($issuedAt, $token->issuedAt());
        $this->assertSame($expiresAt, $token->expiresAt());
    }

    public function testCreateTokenMethodCreatesUniqueItemId()
    {
        // the first item id is taken, so another one is created:
        $databaseStorage = $this->createDatabaseStorage();
        $databaseStorage->table('cart_tokens')->insert(['id' => 'taken', 'cart_id' => 'a3f9c2', 'token' => '{}', 'expires_at' => null]);

        $storage = new class(repository: new CartTokenRepository(storage: $databaseStorage, table: 'cart_tokens')) extends RepositoryTokenStorage {
            private array $hashes = ['taken', 'free', 'secret'];

            protected function randomHash(int $length): string
            {
                return array_shift($this->hashes) ?? '';
            }
        };

        $this->assertSame('free:secret', $storage->createToken(cartId: 'b7e1d4')->id());
    }

    public function testDeleteTokenMethod()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $token = $storage->createToken(cartId: 'a3f9c2');
        $otherToken = $storage->createToken(cartId: 'a3f9c2');

        $storage->deleteToken($token);

        // the other token of the cart is kept:
        $this->assertSame('a3f9c2', $storage->fetchToken(id: $otherToken->id())->cartId());

        $this->expectException(TokenNotFoundException::class);
        $storage->fetchToken(id: $token->id());
    }

    public function testDeleteTokenMethodWithTokenWithoutItemId()
    {
        // e.g. a token of another storage, nothing is deleted:
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $storage->createToken(cartId: 'a3f9c2');

        $storage->deleteToken(new CartToken(id: 'a3f9c2', cartId: 'a3f9c2', issuedBy: 'cartid', issuedAt: new DateTimeImmutable()));

        $this->assertSame(1, $databaseStorage->table('cart_tokens')->count());
    }

    public function testDeleteCartTokensMethod()
    {
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage);
        $storage->createToken(cartId: 'a3f9c2');
        $storage->createToken(cartId: 'a3f9c2');
        $otherToken = $storage->createToken(cartId: 'b7e1d4');

        $storage->deleteCartTokens(cartId: 'a3f9c2');

        $this->assertSame(1, $databaseStorage->table('cart_tokens')->count());
        $this->assertSame('b7e1d4', $storage->fetchToken(id: $otherToken->id())->cartId());
    }

    public function testDeleteExpiredTokensMethod()
    {
        // a token expired, one valid and one without expiry:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock);
        $storage->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('-1 hour'));
        $validToken = $storage->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));
        $neverToken = $storage->createToken(cartId: 'a3f9c2');

        $this->assertTrue($storage->deleteExpiredTokens());

        $this->assertSame(2, $databaseStorage->table('cart_tokens')->count());
        $this->assertSame('a3f9c2', $storage->fetchToken(id: $validToken->id())->cartId());
        $this->assertSame('a3f9c2', $storage->fetchToken(id: $neverToken->id())->cartId());
    }

    public function testDeleteExpiredTokensMethodKeepsTokenAtExpiry()
    {
        // near miss, exactly at the expiry:
        $clock = $this->createClock();
        $databaseStorage = $this->createDatabaseStorage();
        $storage = $this->createStorage(databaseStorage: $databaseStorage, clock: $clock);
        $storage->createToken(cartId: 'a3f9c2', expiresAt: $clock->now());

        $this->assertTrue($storage->deleteExpiredTokens());
        $this->assertSame(1, $databaseStorage->table('cart_tokens')->count());
    }
}