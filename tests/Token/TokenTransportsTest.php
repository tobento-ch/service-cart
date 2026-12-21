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
use RuntimeException;
use Tobento\Service\Cart\Exception\TokenTransportException;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CookieTransport;
use Tobento\Service\Cart\Token\HeaderTransport;
use Tobento\Service\Cart\Token\TokenTransportInterface;
use Tobento\Service\Cart\Token\TokenTransports;
use Tobento\Service\Cart\Token\TokenTransportsInterface;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;
use Tobento\Service\Cookie\CookieValuesInterface;

class TokenTransportsTest extends TestCase
{
    /**
     * Returns a request with the cookie values and cookies, as set by the cookie middleware.
     *
     * @param array<string, string> $cookieValues
     * @param array<string, string> $headers
     */
    protected function createRequest(array $cookieValues = [], array $headers = [], null|CookiesInterface $cookies = null): ServerRequestInterface
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart')
            ->withAttribute(CookieValuesInterface::class, new CookieValues($cookieValues))
            ->withAttribute(CookiesInterface::class, $cookies ?? new Cookies(new CookieFactory()));

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request;
    }

    protected function createResponse(): ResponseInterface
    {
        return new Psr17Factory()->createResponse(200);
    }

    protected function createToken(): CartToken
    {
        return new CartToken(id: 'token-1', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: new DateTimeImmutable('2026-03-01 12:00:00'));
    }

    public function testThatImplementsInterfaces()
    {
        $transports = new TokenTransports();

        $this->assertInstanceOf(TokenTransportsInterface::class, $transports);
        $this->assertInstanceOf(TokenTransportInterface::class, $transports);
    }

    public function testConstructorWithTransports()
    {
        $cookie = new CookieTransport();
        $header = new HeaderTransport();
        $transports = new TokenTransports($cookie, $header);

        $this->assertSame($cookie, $transports->get(name: 'cookie'));
        $this->assertSame($header, $transports->get(name: 'header'));
    }

    public function testAddMethodAddsByName()
    {
        $transport = new HeaderTransport(name: 'api');
        $transports = new TokenTransports();

        $this->assertSame($transports, $transports->add($transport));
        $this->assertSame($transport, $transports->get(name: 'api'));
    }

    public function testAddMethodReplacesTransportWithSameName()
    {
        $transport = new HeaderTransport(headerName: 'X-Basket');
        $transports = new TokenTransports(new HeaderTransport())->add($transport);

        $this->assertSame($transport, $transports->get(name: 'header'));
    }

    public function testRegisterMethodCreatesTransportOnFirstUse()
    {
        $created = 0;
        $transports = new TokenTransports();

        $this->assertSame($transports, $transports->register(name: 'header', transport: function (string $name) use (&$created): TokenTransportInterface {
            $created++;
            return new HeaderTransport(name: $name);
        }));

        $this->assertSame(0, $created);

        $transport = $transports->get(name: 'header');

        // created once, with the name:
        $this->assertSame('header', $transport->name());
        $this->assertSame($transport, $transports->get(name: 'header'));
        $this->assertSame(1, $created);
    }

    public function testHasMethod()
    {
        $transports = new TokenTransports(new HeaderTransport());
        $transports->register(name: 'cookie', transport: fn (): TokenTransportInterface => new CookieTransport());

        $this->assertTrue($transports->has(name: 'header'));
        $this->assertTrue($transports->has(name: 'cookie'));
        $this->assertFalse($transports->has(name: 'api'));
        // near miss, case-sensitive:
        $this->assertFalse($transports->has(name: 'Header'));
    }

    public function testGetMethodThrowsTokenTransportExceptionIfNotFound()
    {
        $this->expectException(TokenTransportException::class);
        $this->expectExceptionMessage('Transport [api] not found!');

        new TokenTransports(new HeaderTransport())->get(name: 'api');
    }

    public function testGetMethodThrowsTokenTransportExceptionIfCreatingFails()
    {
        $transports = new TokenTransports();
        $transports->register(name: 'header', transport: fn (): TokenTransportInterface => throw new RuntimeException('Missing header name'));

        try {
            $transports->get(name: 'header');
            $this->fail('No exception thrown');
        } catch (TokenTransportException $e) {
            $this->assertSame('Missing header name', $e->getMessage());
            $this->assertInstanceOf(RuntimeException::class, $e->getPrevious());
        }
    }

    public function testOnlyMethodReturnsNewInstanceWithTransports()
    {
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $onlyTransports = $transports->only(names: ['header', 'api']);

        $this->assertNotSame($transports, $onlyTransports);
        $this->assertInstanceOf(TokenTransports::class, $onlyTransports);
        $this->assertFalse($onlyTransports->has(name: 'cookie'));
        $this->assertTrue($onlyTransports->has(name: 'header'));
        // the unknown name is ignored:
        $this->assertFalse($onlyTransports->has(name: 'api'));
        $this->assertTrue($transports->has(name: 'cookie'));
    }

    public function testNameMethod()
    {
        $this->assertSame('transports', new TokenTransports(new HeaderTransport())->name());
    }

    public function testNameMethodReturnsNameOfTransportFetchedBy()
    {
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $transports->fetchTokenId($this->createRequest(headers: ['X-Cart-Token' => 'token-1']));

        $this->assertSame('header', $transports->name());
    }

    public function testFetchTokenIdMethodOfFirstTransportWithToken()
    {
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());

        $this->assertSame('token-1', $transports->fetchTokenId($this->createRequest(headers: ['X-Cart-Token' => 'token-1'])));
        $this->assertSame('token-2', $transports->fetchTokenId($this->createRequest(cookieValues: ['cart_token' => 'token-2'])));
    }

    public function testFetchTokenIdMethodInOrderAdded()
    {
        // both have a token, the first added wins:
        $request = $this->createRequest(cookieValues: ['cart_token' => 'cookie-token'], headers: ['X-Cart-Token' => 'header-token']);

        $this->assertSame('cookie-token', new TokenTransports(new CookieTransport(), new HeaderTransport())->fetchTokenId($request));
        $this->assertSame('header-token', new TokenTransports(new HeaderTransport(), new CookieTransport())->fetchTokenId($request));
    }

    public function testFetchTokenIdMethodForgetsTransportOfFormerRequest()
    {
        // e.g. with a long-running server, the next request without a token:
        $cookies = new Cookies(new CookieFactory());
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $transports->fetchTokenId($this->createRequest(headers: ['X-Cart-Token' => 'token-0']));

        $request = $this->createRequest(cookies: $cookies);

        $this->assertNull($transports->fetchTokenId($request));
        $this->assertSame('transports', $transports->name());

        // a new cart, by all transports:
        $response = $transports->commitToken(token: $this->createToken(), request: $request, response: $this->createResponse());
        $this->assertSame('token-1', $response->getHeaderLine('X-Cart-Token'));
        $this->assertSame('token-1', $cookies->get(name: 'cart_token')?->value());
    }

    public function testFetchTokenIdMethodReturnsNull()
    {
        $this->assertNull(new TokenTransports(new CookieTransport(), new HeaderTransport())->fetchTokenId($this->createRequest()));
        $this->assertNull(new TokenTransports()->fetchTokenId($this->createRequest()));
    }

    public function testCommitTokenMethodByTransportFetchedBy()
    {
        // only the transport the token came with:
        $cookies = new Cookies(new CookieFactory());
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $request = $this->createRequest(headers: ['X-Cart-Token' => 'token-0'], cookies: $cookies);
        $transports->fetchTokenId($request);

        $response = $transports->commitToken(token: $this->createToken(), request: $request, response: $this->createResponse());

        $this->assertSame('token-1', $response->getHeaderLine('X-Cart-Token'));
        $this->assertNull($cookies->get(name: 'cart_token'));
    }

    public function testCommitTokenMethodByAllTransportsIfNoneFetched()
    {
        // e.g. a new cart, the client keeps the token of its transport:
        $cookies = new Cookies(new CookieFactory());
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $request = $this->createRequest(cookies: $cookies);

        $response = $transports->commitToken(token: $this->createToken(), request: $request, response: $this->createResponse());

        $this->assertSame('token-1', $response->getHeaderLine('X-Cart-Token'));
        $this->assertSame('token-1', $cookies->get(name: 'cart_token')?->value());
    }

    public function testRemoveTokenMethodByTransportFetchedBy()
    {
        $cookies = new Cookies(new CookieFactory());
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());
        $request = $this->createRequest(headers: ['X-Cart-Token' => 'token-1'], cookies: $cookies);
        $transports->fetchTokenId($request);

        $transports->removeToken(token: $this->createToken(), request: $request, response: $this->createResponse());

        // near miss, the cookie is not cleared:
        $this->assertNull($cookies->get(name: 'cart_token'));
    }

    public function testRemoveTokenMethodByAllTransportsIfNoneFetched()
    {
        $cookies = new Cookies(new CookieFactory());
        $transports = new TokenTransports(new CookieTransport(), new HeaderTransport());

        $transports->removeToken(token: $this->createToken(), request: $this->createRequest(cookies: $cookies), response: $this->createResponse());

        $this->assertSame('', $cookies->get(name: 'cart_token')?->value());
    }
}