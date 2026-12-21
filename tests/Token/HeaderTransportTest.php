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
use Tobento\Service\Cart\Token\HeaderTransport;
use Tobento\Service\Cart\Token\TokenTransportInterface;

class HeaderTransportTest extends TestCase
{
    protected function createRequest(null|string $tokenId = null, string $headerName = 'X-Cart-Token'): ServerRequestInterface
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart');

        return $tokenId === null ? $request : $request->withHeader($headerName, $tokenId);
    }

    protected function createResponse(): ResponseInterface
    {
        return new Psr17Factory()->createResponse(200);
    }

    protected function createToken(string $id = 'token-1'): CartToken
    {
        return new CartToken(
            id: $id,
            cartId: 'a3f9c2',
            issuedBy: 'inmemory',
            issuedAt: new DateTimeImmutable('2026-03-01 12:00:00 UTC'),
        );
    }

    public function testThatImplementsTokenTransportInterface()
    {
        $this->assertInstanceOf(TokenTransportInterface::class, new HeaderTransport());
    }

    public function testDefaultValues()
    {
        $transport = new HeaderTransport();

        $this->assertSame('header', $transport->name());
        $this->assertSame('token-1', $transport->fetchTokenId($this->createRequest(tokenId: 'token-1', headerName: 'X-Cart-Token')));
    }

    public function testConstructorWithAllParameters()
    {
        $transport = new HeaderTransport(name: 'api', headerName: 'X-Basket');

        $this->assertSame('api', $transport->name());
        $this->assertSame('token-1', $transport->fetchTokenId($this->createRequest(tokenId: 'token-1', headerName: 'X-Basket')));
        // near miss, the default header:
        $this->assertNull($transport->fetchTokenId($this->createRequest(tokenId: 'token-1', headerName: 'X-Cart-Token')));
    }

    public function testNameMethod()
    {
        $this->assertSame('header', new HeaderTransport()->name());
    }

    public function testFetchTokenIdMethod()
    {
        $this->assertSame('token-1', new HeaderTransport()->fetchTokenId($this->createRequest(tokenId: 'token-1')));
    }

    public function testFetchTokenIdMethodIsCaseInsensitive()
    {
        // header names are case-insensitive:
        $this->assertSame('token-1', new HeaderTransport()->fetchTokenId($this->createRequest(tokenId: 'token-1', headerName: 'x-cart-token')));
    }

    public function testFetchTokenIdMethodReturnsNullWithoutHeader()
    {
        $this->assertNull(new HeaderTransport()->fetchTokenId($this->createRequest()));
    }

    public function testFetchTokenIdMethodReturnsNullIfHeaderIsEmpty()
    {
        // like the cookie transport, an empty value is no token:
        $this->assertNull(new HeaderTransport()->fetchTokenId($this->createRequest(tokenId: '')));
    }

    public function testCommitTokenMethodAddsHeader()
    {
        $response = new HeaderTransport()->commitToken(token: $this->createToken(), request: $this->createRequest(), response: $this->createResponse());

        $this->assertSame('token-1', $response->getHeaderLine('X-Cart-Token'));
    }

    public function testCommitTokenMethodWithSameTokenAsRequest()
    {
        // the client has it already:
        $response = $this->createResponse();

        $newResponse = new HeaderTransport()->commitToken(token: $this->createToken(), request: $this->createRequest(tokenId: 'token-1'), response: $response);

        $this->assertSame($response, $newResponse);
        $this->assertFalse($newResponse->hasHeader('X-Cart-Token'));
    }

    public function testCommitTokenMethodWithOtherTokenThanRequest()
    {
        // near miss, e.g. a new token for another cart:
        $response = new HeaderTransport()->commitToken(token: $this->createToken(id: 'token-2'), request: $this->createRequest(tokenId: 'token-1'), response: $this->createResponse());

        $this->assertSame('token-2', $response->getHeaderLine('X-Cart-Token'));
    }

    public function testCommitTokenMethodWithHeaderName()
    {
        $response = new HeaderTransport(headerName: 'X-Basket')->commitToken(token: $this->createToken(), request: $this->createRequest(), response: $this->createResponse());

        $this->assertSame('token-1', $response->getHeaderLine('X-Basket'));
        $this->assertFalse($response->hasHeader('X-Cart-Token'));
    }

    public function testRemoveTokenMethodReturnsResponseUnchanged()
    {
        // a header cannot be removed on the client, the client drops the token when the cart is not found:
        $response = $this->createResponse();

        $this->assertSame($response, new HeaderTransport()->removeToken(token: $this->createToken(), request: $this->createRequest(tokenId: 'token-1'), response: $response));
    }
}