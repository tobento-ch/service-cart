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
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CookieTransport;
use Tobento\Service\Cart\Token\TokenTransportInterface;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;
use Tobento\Service\Cookie\CookieValuesInterface;

class CookieTransportTest extends TestCase
{
    protected function createClock(): FrozenClock
    {
        return new FrozenClock(new DateTimeImmutable('2026-03-01 12:00:00 UTC'));
    }

    /**
     * Returns a request with the cookie values and cookies, as set by the cookie middleware.
     *
     * @param array<string, string> $values The incoming cookie values.
     */
    protected function createRequest(array $values = [], null|CookiesInterface $cookies = null): ServerRequestInterface
    {
        return new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart')
            ->withAttribute(CookieValuesInterface::class, new CookieValues($values))
            ->withAttribute(CookiesInterface::class, $cookies ?? new Cookies(new CookieFactory()));
    }

    protected function createResponse(): ResponseInterface
    {
        return new Psr17Factory()->createResponse(200);
    }

    protected function createToken(null|DateTimeImmutable $expiresAt = null): CartToken
    {
        return new CartToken(
            id: 'token-1',
            cartId: 'a3f9c2',
            issuedBy: 'inmemory',
            issuedAt: new DateTimeImmutable('2026-03-01 12:00:00 UTC'),
            expiresAt: $expiresAt,
        );
    }

    public function testThatImplementsTokenTransportInterface()
    {
        $this->assertInstanceOf(TokenTransportInterface::class, new CookieTransport());
    }

    public function testDefaultValues()
    {
        $transport = new CookieTransport();

        $this->assertSame('cart_token', $transport->cookieName());
        $this->assertSame('cookie', $transport->name());
    }

    public function testConstructorWithAllParameters()
    {
        $cookies = new Cookies(new CookieFactory());
        $transport = new CookieTransport(
            clock: $this->createClock(),
            cookieName: 'basket_token',
            lifetime: 3600,
            path: '/shop',
            domain: 'example.com',
            secure: true,
            httpOnly: false,
            sameSite: 'Strict',
        );

        $transport->commitToken(token: $this->createToken(), request: $this->createRequest(cookies: $cookies), response: $this->createResponse());
        $cookie = $cookies->get(name: 'basket_token');

        $this->assertSame('basket_token', $transport->cookieName());
        $this->assertSame(3600, $cookie?->lifetime());
        $this->assertSame('/shop', $cookie?->path());
        $this->assertSame('example.com', $cookie?->domain());
        $this->assertTrue($cookie?->secure());
        $this->assertFalse($cookie?->httpOnly());
        $this->assertSame('Strict', $cookie?->sameSite()?->value());
    }

    public function testCookieNameMethod()
    {
        $this->assertSame('basket_token', new CookieTransport(cookieName: 'basket_token')->cookieName());
    }

    public function testNameMethod()
    {
        $this->assertSame('cookie', new CookieTransport()->name());
    }

    public function testFetchTokenIdMethod()
    {
        $this->assertSame('token-1', new CookieTransport()->fetchTokenId($this->createRequest(values: ['cart_token' => 'token-1'])));
    }

    public function testFetchTokenIdMethodReturnsNull()
    {
        $transport = new CookieTransport();

        $this->assertNull($transport->fetchTokenId($this->createRequest()));
        $this->assertNull($transport->fetchTokenId($this->createRequest(values: ['cart_token' => ''])));
        // near miss, another cookie name:
        $this->assertNull($transport->fetchTokenId($this->createRequest(values: ['cart' => 'token-1'])));
    }

    public function testFetchTokenIdMethodWithoutCookieMiddleware()
    {
        // no cookie values on the request:
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart');

        $this->assertNull(new CookieTransport()->fetchTokenId($request));
    }

    public function testCommitTokenMethodAddsCookie()
    {
        $cookies = new Cookies(new CookieFactory());
        $response = $this->createResponse();

        $newResponse = new CookieTransport()->commitToken(token: $this->createToken(), request: $this->createRequest(cookies: $cookies), response: $response);
        $cookie = $cookies->get(name: 'cart_token');

        // the cookies are sent by the cookie middleware, the response is unchanged:
        $this->assertSame($response, $newResponse);
        $this->assertSame('token-1', $cookie?->value());
        $this->assertTrue($cookie?->httpOnly());
        // until the browser is closed:
        $this->assertNull($cookie?->lifetime());
    }

    public function testCommitTokenMethodWithLifetime()
    {
        // for tokens without expiry, renewed on each commit:
        $cookies = new Cookies(new CookieFactory());
        new CookieTransport(lifetime: 3600)->commitToken(token: $this->createToken(), request: $this->createRequest(cookies: $cookies), response: $this->createResponse());

        $this->assertSame(3600, $cookies->get(name: 'cart_token')?->lifetime());
    }

    public function testCommitTokenMethodWithTokenExpiry()
    {
        // the cookie expires with the token, not by the lifetime:
        $cookies = new Cookies(new CookieFactory());
        $token = $this->createToken(expiresAt: new DateTimeImmutable('2026-03-01 14:00:00 UTC'));

        new CookieTransport(clock: $this->createClock(), lifetime: 3600)->commitToken(token: $token, request: $this->createRequest(cookies: $cookies), response: $this->createResponse());

        $this->assertSame(7200, $cookies->get(name: 'cart_token')?->lifetime());
    }

    public function testCommitTokenMethodWithExpiredToken()
    {
        // never a negative lifetime:
        $cookies = new Cookies(new CookieFactory());
        $token = $this->createToken(expiresAt: new DateTimeImmutable('2026-03-01 11:00:00 UTC'));

        new CookieTransport(clock: $this->createClock())->commitToken(token: $token, request: $this->createRequest(cookies: $cookies), response: $this->createResponse());

        $this->assertSame(0, $cookies->get(name: 'cart_token')?->lifetime());
    }

    public function testCommitTokenMethodWithoutCookieMiddleware()
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart');
        $response = $this->createResponse();

        $this->assertSame($response, new CookieTransport()->commitToken(token: $this->createToken(), request: $request, response: $response));
    }

    public function testRemoveTokenMethodClearsCookie()
    {
        $cookies = new Cookies(new CookieFactory());
        $response = $this->createResponse();

        $newResponse = new CookieTransport()->removeToken(token: $this->createToken(), request: $this->createRequest(cookies: $cookies), response: $response);
        $cookie = $cookies->get(name: 'cart_token');

        $this->assertSame($response, $newResponse);
        // an expired cookie, so the browser deletes it:
        $this->assertSame('', $cookie?->value());
        $this->assertTrue(($cookie?->lifetime() ?? 0) < 0);
    }

    public function testRemoveTokenMethodReplacesCommittedCookie()
    {
        $cookies = new Cookies(new CookieFactory());
        $transport = new CookieTransport();
        $request = $this->createRequest(cookies: $cookies);

        $transport->commitToken(token: $this->createToken(), request: $request, response: $this->createResponse());
        $transport->removeToken(token: $this->createToken(), request: $request, response: $this->createResponse());

        $this->assertSame(1, count($cookies->name('cart_token')->all()));
        $this->assertSame('', $cookies->get(name: 'cart_token')?->value());
    }

    public function testRemoveTokenMethodWithoutCookieMiddleware()
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart');
        $response = $this->createResponse();

        $this->assertSame($response, new CookieTransport()->removeToken(token: $this->createToken(), request: $request, response: $response));
    }
}