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
use Tobento\Service\Cart\Token\SessionTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Session\Session;
use Tobento\Service\Session\SessionInterface;

class SessionTokenStorageTest extends TestCase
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

    protected function createStorage(null|SessionInterface $session = null, null|FrozenClock $clock = null): SessionTokenStorage
    {
        return new SessionTokenStorage(session: $session ?? $this->createSession(), clock: $clock ?? $this->createClock());
    }

    public function testThatImplementsTokenStorageInterface()
    {
        $this->assertInstanceOf(TokenStorageInterface::class, $this->createStorage());
    }

    public function testWithClockMethodReturnsNewInstance()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        $newStorage = $storage->withClock(new FrozenClock(new DateTimeImmutable('2026-04-01 12:00:00')));

        $this->assertNotSame($storage, $newStorage);
        // the same session:
        $this->assertSame('a3f9c2', $newStorage->fetchToken(id: $token->id())->cartId());
        $this->assertSame('2026-04-01 12:00:00', $newStorage->createToken(cartId: 'b7e1d4')->issuedAt()->format('Y-m-d H:i:s'));
    }

    public function testNameMethod()
    {
        $this->assertSame('session', $this->createStorage()->name());
    }

    public function testFetchTokenMethod()
    {
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2', expiresAt: new DateTimeImmutable('2026-04-01 12:00:00'));

        $fetched = $storage->fetchToken(id: $token->id());

        $this->assertSame($token->id(), $fetched->id());
        $this->assertSame('a3f9c2', $fetched->cartId());
        $this->assertSame(SessionTokenStorage::class, $fetched->issuedBy());
        $this->assertSame($token->issuedAt()->getTimestamp(), $fetched->issuedAt()->getTimestamp());
        $this->assertSame($token->expiresAt()?->getTimestamp(), $fetched->expiresAt()?->getTimestamp());
    }

    public function testFetchTokenMethodOfSameSessionInNextStorage()
    {
        // e.g. the next request with the same session:
        $session = $this->createSession();
        $token = $this->createStorage(session: $session)->createToken(cartId: 'a3f9c2');

        $this->assertSame('a3f9c2', $this->createStorage(session: $session)->fetchToken(id: $token->id())->cartId());
    }

    public function testFetchTokenMethodThrowsTokenNotFoundExceptionIfNone()
    {
        // e.g. the session expired:
        $this->expectException(TokenNotFoundException::class);
        $this->expectExceptionMessage('Data not found');

        $this->createStorage()->fetchToken(id: 'token-1');
    }

    public function testFetchTokenMethodThrowsInvalidTokenExceptionIfIdIsWrong()
    {
        // near miss, another id than the token of the session:
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');

        foreach (['token-1', '', strtoupper($token->id())] as $id) {
            try {
                $storage->fetchToken(id: $id);
                $this->fail('No exception thrown for '.$id);
            } catch (InvalidTokenException $e) {
                $this->assertSame('Invalid token id', $e->getMessage());
                $this->assertSame($token->id(), $e->token()?->id());
            }
        }
    }

    public function testFetchTokenMethodThrowsInvalidTokenExceptionIfSessionDataIsInvalid()
    {
        // with the cause:
        foreach (['not json', '{"id":"token-1"}', ['id' => 'token-1']] as $value) {
            $session = $this->createSession();
            $session->set(key: '_cartToken', value: $value);

            try {
                $this->createStorage(session: $session)->fetchToken(id: 'token-1');
                $this->fail('No exception thrown');
            } catch (InvalidTokenException $e) {
                $this->assertSame('Unable to create session token', $e->getMessage());
                $this->assertNotNull($e->getPrevious());
            }
        }
    }

    public function testFetchTokenMethodThrowsTokenExpiredExceptionAndDeletesToken()
    {
        $clock = $this->createClock();
        $session = $this->createSession();
        $token = $this->createStorage(session: $session, clock: $clock)->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));

        try {
            $this->createStorage(session: $session, clock: $clock->modify('+2 hours'))->fetchToken(id: $token->id());
            $this->fail('No exception thrown');
        } catch (TokenExpiredException $e) {
            $this->assertSame($token->id(), $e->token()?->id());
        }

        $this->assertFalse($session->has(key: '_cartToken'));
    }

    public function testFetchTokenMethodAtExpiry()
    {
        // near miss, exactly at the expiry:
        $clock = $this->createClock();
        $session = $this->createSession();
        $token = $this->createStorage(session: $session, clock: $clock)->createToken(cartId: 'a3f9c2', expiresAt: $clock->now()->modify('+1 hour'));

        $this->assertSame('a3f9c2', $this->createStorage(session: $session, clock: $clock->modify('+1 hour'))->fetchToken(id: $token->id())->cartId());
    }

    public function testCreateTokenMethod()
    {
        $token = $this->createStorage()->createToken(cartId: 'a3f9c2');

        $this->assertInstanceOf(CartToken::class, $token);
        // a random id, not the cart id:
        $this->assertSame(128, strlen($token->id()));
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame(SessionTokenStorage::class, $token->issuedBy());
        $this->assertSame('2026-03-01 12:00:00', $token->issuedAt()->format('Y-m-d H:i:s'));
        $this->assertNull($token->expiresAt());
    }

    public function testCreateTokenMethodStoresTokenAsJsonInSession()
    {
        $session = $this->createSession();
        $token = $this->createStorage(session: $session)->createToken(cartId: 'a3f9c2');

        $this->assertSame(json_encode($token), $session->get(key: '_cartToken'));
    }

    public function testCreateTokenMethodWithDates()
    {
        $issuedAt = new DateTimeImmutable('2026-02-01 12:00:00');
        $expiresAt = new DateTimeImmutable('2026-04-01 12:00:00');

        $token = $this->createStorage()->createToken(cartId: 'a3f9c2', issuedAt: $issuedAt, expiresAt: $expiresAt);

        $this->assertSame($issuedAt, $token->issuedAt());
        $this->assertSame($expiresAt, $token->expiresAt());
    }

    public function testCreateTokenMethodReplacesTokenOfSession()
    {
        // one token per session, e.g. a new token for the cart of the user:
        $storage = $this->createStorage();
        $token = $storage->createToken(cartId: 'a3f9c2');
        $newToken = $storage->createToken(cartId: 'b7e1d4');

        $this->assertSame('b7e1d4', $storage->fetchToken(id: $newToken->id())->cartId());

        $this->expectException(InvalidTokenException::class);
        $storage->fetchToken(id: $token->id());
    }

    public function testCreateTokenMethodKeepsOtherSessionData()
    {
        $session = $this->createSession();
        $session->set(key: 'locale', value: 'de-CH');

        $this->createStorage(session: $session)->createToken(cartId: 'a3f9c2');

        $this->assertSame('de-CH', $session->get(key: 'locale'));
    }

    public function testDeleteTokenMethod()
    {
        $session = $this->createSession();
        $storage = $this->createStorage(session: $session);
        $token = $storage->createToken(cartId: 'a3f9c2');

        $storage->deleteToken($token);

        $this->assertFalse($session->has(key: '_cartToken'));

        $this->expectException(TokenNotFoundException::class);
        $storage->fetchToken(id: $token->id());
    }
}