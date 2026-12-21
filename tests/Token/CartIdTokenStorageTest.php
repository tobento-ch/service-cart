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
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Cart\Token\CartIdTokenStorage;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\FrozenClock;

class CartIdTokenStorageTest extends TestCase
{
    protected function createStorage(): CartIdTokenStorage
    {
        return new CartIdTokenStorage(clock: new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00')));
    }

    public function testThatImplementsTokenStorageInterface()
    {
        $this->assertInstanceOf(TokenStorageInterface::class, $this->createStorage());
    }

    public function testNameMethod()
    {
        $this->assertSame('cartid', $this->createStorage()->name());
    }

    public function testFetchTokenMethodReturnsTokenOfCartId()
    {
        // nothing is stored, the token id is the cart id:
        $token = $this->createStorage()->fetchToken(id: 'a3f9c2');

        $this->assertSame('a3f9c2', $token->id());
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame(CartIdTokenStorage::class, $token->issuedBy());
        $this->assertSame('2026-03-01 12:00:00', $token->issuedAt()->format('Y-m-d H:i:s'));
        $this->assertNull($token->expiresAt());
    }

    public function testFetchTokenMethodOfAnyId()
    {
        // the cart storage checks if the cart exists:
        $this->assertSame('unknown', $this->createStorage()->fetchToken(id: 'unknown')->cartId());
    }

    public function testFetchTokenMethodThrowsTokenNotFoundExceptionIfIdIsEmpty()
    {
        foreach (['', '  '] as $id) {
            try {
                $this->createStorage()->fetchToken(id: $id);
                $this->fail('No exception thrown for "'.$id.'"');
            } catch (TokenNotFoundException $e) {
                $this->assertSame('Invalid id', $e->getMessage());
            }
        }
    }

    public function testCreateTokenMethod()
    {
        $token = $this->createStorage()->createToken(cartId: 'a3f9c2');

        $this->assertInstanceOf(CartToken::class, $token);
        $this->assertSame('a3f9c2', $token->id());
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame(CartIdTokenStorage::class, $token->issuedBy());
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

    public function testDeleteTokenMethodDeletesNothing()
    {
        // nothing is stored, so the cart id still gives a token:
        $storage = $this->createStorage();
        $storage->deleteToken($storage->createToken(cartId: 'a3f9c2'));

        $this->assertSame('a3f9c2', $storage->fetchToken(id: 'a3f9c2')->cartId());
    }
}