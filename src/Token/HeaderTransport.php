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

namespace Tobento\Service\Cart\Token;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * HeaderTransport, e.g. for a headless shop, a JavaScript frontend or an app.
 */
class HeaderTransport implements TokenTransportInterface
{
    /**
     * Create a new HeaderTransport.
     *
     * @param string $name The transport name
     * @param string $headerName
     */
    public function __construct(
        protected string $name = 'header',
        protected string $headerName = 'X-Cart-Token',
    ) {}

    /**
     * Returns token transport name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Fetch token id from incoming request.
     *
     * @param ServerRequestInterface $request
     * @return null|string
     */
    public function fetchTokenId(ServerRequestInterface $request): null|string
    {
        $value = $request->getHeaderLine($this->headerName);

        return $value !== '' ? $value : null;
    }

    /**
     * Commit token to the outgoing response.
     *
     * @param CartTokenInterface $token
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @return ResponseInterface
     */
    public function commitToken(
        CartTokenInterface $token,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        if (
            $request->hasHeader($this->headerName)
            && $request->getHeaderLine($this->headerName) === $token->id()
        ) {
            return $response;
        }

        return $response->withAddedHeader($this->headerName, $token->id());
    }

    /**
     * Remove token from the outgoing response.
     *
     * @param CartTokenInterface $token
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @return ResponseInterface
     */
    public function removeToken(
        CartTokenInterface $token,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        return $response;
    }
}