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
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\FrozenClock;

class InMemoryTokenStorageTest extends TestCase
{
    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    protected function createStorage(null|FrozenClock $clock = null): InMemoryTokenStorage
    {
        return new InMemoryTokenStorage(clock: $clock ?? $this->createClock());
    }

    public function testThatImplementsTokenStorageInterface()
    {
        $this->assertInstanceOf(TokenStorageInterface::class, $this->createStorage());
    }

    public function testConstructorWithTokens()
    {
        $token = new CartToken(id: 'token-1', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: new DateTimeImmutable('2026-03-01 12:00:00'));
        $storage = new InMemoryTokenStorage(clock: $this->createClock(), tokens: ['token-1' => $token]);

        $this->assertSame($token, $storage->fetchToken(id: 'token-1'));
    }

    public function testWithClockMethodReturnsNewInstanceWithTokens()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        $this->assertSame($token, $newStorage->fetchToken(id: $token->id()));
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createToken(cartId: 'b7e1d4')->issuedAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('inmemory', $this->createStorage()->name());
    }

    public function testFetchTokenMethod()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');

        $this->assertSame($token, $storage->fetchToken(id: $token->id()));
    }

    public function testFetchTokenMethodThrowsTokenNotFoundException()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');

        foreach (['unknown', '', strtoupper($token->id())] as $id) {
            try {
                $storage->fetchToken(id: $id);
                $this->fail('No exception thrown for '.$id);
            } catch (TokenNotFoundException $e) {
                $this->assertSame('Data not found', $e->getMessage());
            }
        }
    }

    public function testFetchTokenMethodThrowsInvalidTokenExceptionIfIdDiffers()
    {
        // a token stored under another id, e.g. passed to the constructor:
        $token = new CartToken(id: 'token-2', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: new DateTimeImmutable('2026-03-01 12:00:00'));
        $storage = new InMemoryTokenStorage(clock: $this->createClock(), tokens: ['token-1' => $token]);

        try {
            $storage->fetchToken(id: 'token-1');
            $this->fail('No exception thrown');
        } catch (InvalidTokenException $e) {
            $this->assertSame('Invalid token id', $e->getMessage());
            $this->assertSame($token, $e->token());
        }
    }

    public function testFetchTokenMethodThrowsTokenExpiredExceptionAndDeletesToken()
    {
        $clock = $this->createClock();
        $storage = $this->createStorage(clock: $clock);
        $token = $storage->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));
        $laterStorage = $storage->withClock($clock->modify('+2 hours'));

        try {
            $laterStorage->fetchToken(id: $token->id());
            $this->fail('No exception thrown');
        } catch (TokenExpiredException $e) {
            // an invalid token, with the token to remove it:
            $this->assertInstanceOf(InvalidTokenException::class, $e);
            $this->assertSame($token, $e->token());
        }

        // deleted:
        $this->expectException(TokenNotFoundException::class);
        $laterStorage->fetchToken(id: $token->id());
    }

    public function testFetchTokenMethodAtExpiry()
    {
        // near miss, exactly at the expiry:
        $clock = $this->createClock();
        $storage = $this->createStorage(clock: $clock);
        $token = $storage->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));

        $this->assertSame($token, $storage->withClock($clock->modify('+1 hour'))->fetchToken(id: $token->id()));
    }

    public function testFetchTokenMethodWithoutExpiry()
    {
        $clock = $this->createClock();
        $storage = $this->createStorage(clock: $clock);
        $token = $storage->createToken(cartId: 'a3f9c2');

        $this->assertSame($token, $storage->withClock($clock->modify('+400 days'))->fetchToken(id: $token->id()));
    }

    public function testCreateTokenMethod()
    {
        $token = $this->createStorage()->createToken(cartId: 'a3f9c2');

        $this->assertInstanceOf(CartToken::class, $token);
        // a random id, not the cart id:
        $this->assertSame(128, strlen($token->id()));
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame(InMemoryTokenStorage::class, $token->issuedBy());
        $this->assertSame('2026-03-01 12:00:00', $token->issuedAt()->format('Y-m-d H:i:s'));
        $this->assertNull($token->expiresAt());
    }

    public function testCreateTokenMethodWithDates()
    {
        $issuedAt = new DateTimeImmutable('2026-02-01 12:00:00');
        $expiresAt = new DateTimeImmutable('2026-04-01 12:00:00');

        $token = $this->createStorage()->createToken(cartId: 'a3f9c2', issuedAt: $issuedAt, expiresAt: $expiresAt);

        $this->assertSame($issuedAt, $token->issuedAt());
        $this->assertSame($expiresAt, $token->expiresAt());
    }

    public function testCreateTokenMethodCreatesRandomIds()
    {
        // e.g. two visitors with a token for the same cart:
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        $otherToken = $storage->createToken(cartId: 'a3f9c2');

        $this->assertNotSame($token->id(), $otherToken->id());
        $this->assertSame($otherToken, $storage->fetchToken(id: $otherToken->id()));
    }

    public function testDeleteTokenMethod()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        $otherToken = $storage->createToken(cartId: 'b7e1d4');

        $storage->deleteToken($token);

        // the other token is kept:
        $this->assertSame($otherToken, $storage->fetchToken(id: $otherToken->id()));

        $this->expectException(TokenNotFoundException::class);
        $storage->fetchToken(id: $token->id());
    }

    public function testDeleteTokenMethodWithTokenNotStored()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');

        $storage->deleteToken(new CartToken(id: 'unknown', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: new DateTimeImmutable()));

        $this->assertSame($token, $storage->fetchToken(id: $token->id()));
    }
}