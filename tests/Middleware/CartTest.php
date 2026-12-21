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

namespace Tobento\Service\Cart\Test\Middleware;

use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\CartStorageException;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Middleware\Cart;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Token\CartTokenInterface;
use Tobento\Service\Cart\Token\HeaderTransport;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Cart\Token\TokenTransportInterface;

class CartTest extends TestCase
{
    protected function createMiddleware(ContainerInterface $container): Cart
    {
        return new Cart(
            currentCart: $container->get(CurrentCartInterface::class),
            tokenTransport: $container->get(TokenTransportInterface::class),
        );
    }

    /**
     * A handler calling the callback with the request, returning an empty response.
     *
     * @param callable(ServerRequestInterface): void $callback
     */
    protected function createHandler(callable $callback): RequestHandlerInterface
    {
        return new class($callback) implements RequestHandlerInterface {
            /**
             * @var callable(ServerRequestInterface): void
             */
            private $callback;

            public function __construct(callable $callback)
            {
                $this->callback = $callback;
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->callback)($request);
                return new Psr17Factory()->createResponse(200);
            }
        };
    }

    /**
     * A header transport showing a removed token by the header X-Cart-Token-Removed, as the header transport does nothing.
     */
    protected function createRemovingTokenTransport(): TokenTransportInterface
    {
        return new class() extends HeaderTransport {
            public function removeToken(
                CartTokenInterface $token,
                ServerRequestInterface $request,
                ResponseInterface $response,
            ): ResponseInterface {
                return $response->withHeader('X-Cart-Token-Removed', $token->id());
            }
        };
    }

    protected function createRequest(null|string $tokenId = null): ServerRequestInterface
    {
        $request = new Psr17Factory()->createServerRequest('GET', 'https://example.com/cart');

        return $tokenId === null ? $request : $request->withHeader('X-Cart-Token', $tokenId);
    }

    /**
     * Returns the token id of a cart with a pen stored by a first request.
     */
    protected function storeCart(ContainerInterface $container): string
    {
        $response = $this->createMiddleware($container)->process(
            request: $this->createRequest(),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {
                $currentCart = $request->getAttribute(CurrentCartInterface::class);
                $currentCart->save($currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));
            }),
        );

        return $response->getHeaderLine('X-Cart-Token');
    }

    public function testThatImplementsMiddlewareInterface()
    {
        $this->assertInstanceOf(MiddlewareInterface::class, $this->createMiddleware(Factory::createContainer()));
    }

    public function testProcessMethodAddsCurrentCartToRequest()
    {
        $container = Factory::createContainer();
        $currentCart = null;

        $this->createMiddleware($container)->process(
            request: $this->createRequest(),
            handler: $this->createHandler(function (ServerRequestInterface $request) use (&$currentCart): void {
                $currentCart = $request->getAttribute(CurrentCartInterface::class);
            }),
        );

        // the instance passed in, e.g. bound in the container:
        $this->assertSame($container->get(CurrentCartInterface::class), $currentCart);
    }

    public function testProcessMethodWithoutTokenAndCartNotUsed()
    {
        $container = Factory::createContainer();

        $response = $this->createMiddleware($container)->process(
            request: $this->createRequest(),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {}),
        );

        $this->assertFalse($response->hasHeader('X-Cart-Token'));
    }

    public function testProcessMethodWithoutTokenAndCartNotSaved()
    {
        // a new cart only shown, e.g. an empty mini cart, is not stored:
        $container = Factory::createContainer();

        $response = $this->createMiddleware($container)->process(
            request: $this->createRequest(),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {
                $request->getAttribute(CurrentCartInterface::class)->cart();
            }),
        );

        $this->assertFalse($response->hasHeader('X-Cart-Token'));
    }

    public function testProcessMethodWithoutTokenAndCartSavedCommitsToken()
    {
        $container = Factory::createContainer();
        $tokenId = $this->storeCart($container);

        $this->assertNotSame('', $tokenId);
        $token = $container->get(TokenStorageInterface::class)->fetchToken($tokenId);
        $cart = $container->get(StorageInterface::class)->fetchCart($token->cartId());
        $this->assertSame(1, $cart->items()->count());
    }

    public function testProcessMethodWithTokenStartsCart()
    {
        $container = Factory::createContainer();
        $tokenId = $this->storeCart($container);
        $cart = null;

        // the next request with the token:
        $response = $this->createMiddleware($container)->process(
            request: $this->createRequest(tokenId: $tokenId),
            handler: $this->createHandler(function (ServerRequestInterface $request) use (&$cart): void {
                $cart = $request->getAttribute(CurrentCartInterface::class)->cart();
            }),
        );

        $this->assertInstanceOf(CartInterface::class, $cart);
        $this->assertSame(1, $cart->items()->count());
        // the token is unchanged, so the header transport does not send it again:
        $this->assertFalse($response->hasHeader('X-Cart-Token'));
    }

    public function testProcessMethodWithTokenAndCartSaved()
    {
        $container = Factory::createContainer();
        $tokenId = $this->storeCart($container);

        $this->createMiddleware($container)->process(
            request: $this->createRequest(tokenId: $tokenId),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {
                $currentCart = $request->getAttribute(CurrentCartInterface::class);
                $currentCart->save($currentCart->cart()->withAddedItem(new Item(id: '2', cart: 'product')));
            }),
        );

        $token = $container->get(TokenStorageInterface::class)->fetchToken($tokenId);
        $cart = $container->get(StorageInterface::class)->fetchCart($token->cartId());
        $this->assertSame(2, $cart->items()->count());
    }

    public function testProcessMethodWithUnknownTokenRemovesToken()
    {
        $container = Factory::createContainer();
        $middleware = new Cart(
            currentCart: $container->get(CurrentCartInterface::class),
            tokenTransport: $this->createRemovingTokenTransport(),
        );

        $response = $middleware->process(
            request: $this->createRequest(tokenId: 'unknown'),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {
                $request->getAttribute(CurrentCartInterface::class)->cart();
            }),
        );

        $this->assertSame('unknown', $response->getHeaderLine('X-Cart-Token-Removed'));
        $this->assertFalse($response->hasHeader('X-Cart-Token'));
    }

    public function testProcessMethodWithUnknownTokenAndCartNotUsed()
    {
        // the token is checked on first use of the cart only:
        $container = Factory::createContainer();
        $middleware = new Cart(
            currentCart: $container->get(CurrentCartInterface::class),
            tokenTransport: $this->createRemovingTokenTransport(),
        );

        $response = $middleware->process(
            request: $this->createRequest(tokenId: 'unknown'),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {}),
        );

        $this->assertFalse($response->hasHeader('X-Cart-Token-Removed'));
    }

    public function testProcessMethodWithDeletedCartRemovesToken()
    {
        // e.g. after the order:
        $container = Factory::createContainer();
        $tokenId = $this->storeCart($container);
        $cartId = $container->get(TokenStorageInterface::class)->fetchToken($tokenId)->cartId();
        $middleware = new Cart(
            currentCart: $container->get(CurrentCartInterface::class),
            tokenTransport: $this->createRemovingTokenTransport(),
        );

        $response = $middleware->process(
            request: $this->createRequest(tokenId: $tokenId),
            handler: $this->createHandler(function (ServerRequestInterface $request): void {
                $request->getAttribute(CurrentCartInterface::class)->delete();
            }),
        );

        $this->assertSame($tokenId, $response->getHeaderLine('X-Cart-Token-Removed'));
        // the cart is deleted:
        $this->expectException(CartNotFoundException::class);
        $container->get(StorageInterface::class)->fetchCart($cartId);
    }

    public function testProcessMethodThrowsCartExceptionIfPersistingFails()
    {
        // not caught, e.g. for the error handler of the app:
        $container = Factory::createContainer();
        $container->set(StorageInterface::class, new class(Factory::createCartFactory()) extends InMemoryStorage {
            public function updateCart(CartInterface $cart): CartInterface
            {
                throw new CartStorageException('Cart could not be stored');
            }
        });

        $this->expectException(CartStorageException::class);
        $this->expectExceptionMessage('Cart could not be stored');

        $this->storeCart($container);
    }
}