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

namespace Tobento\Service\Cart\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Token\TokenTransportInterface;

/**
 * Starts the cart of the current visitor by token if one exists and persists it after the response.
 *
 * The current cart is passed in, e.g. the instance an app binds in its container,
 * so it is available outside of the request too, e.g. in a view.
 */
class Cart implements MiddlewareInterface
{
    /**
     * Create a new Cart.
     *
     * @param CurrentCartInterface $currentCart
     * @param TokenTransportInterface $tokenTransport
     */
    public function __construct(
        protected CurrentCartInterface $currentCart,
        protected TokenTransportInterface $tokenTransport,
    ) {}

    /**
     * Process the middleware.
     *
     * @param ServerRequestInterface $request
     * @param RequestHandlerInterface $handler
     * @return ResponseInterface
     * @throws CartExceptionInterface
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $currentCart = $this->currentCart;

        // Add the current cart to the request:
        $request = $request->withAttribute(CurrentCartInterface::class, $currentCart);

        // Handle token, also without one, to start each request without the cart of a previous one:
        $currentCart->start($this->tokenTransport->fetchTokenId($request));

        // Handle the response:
        $response = $handler->handle($request);

        $result = $currentCart->persist();

        $token = $result->tokenToCommit();

        if (!is_null($token)) {
            return $this->tokenTransport->commitToken(
                token: $token,
                request: $request,
                response: $response,
            );
        }

        $token = $result->tokenToRemove();

        if (!is_null($token)) {
            return $this->tokenTransport->removeToken(
                token: $token,
                request: $request,
                response: $response,
            );
        }

        return $response;
    }
}