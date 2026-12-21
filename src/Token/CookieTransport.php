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

use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Tobento\Service\Clock\SystemClock;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValuesInterface;

/**
 * CookieTransport: uses the cookie values and cookies set on the request by the cookie middleware.
 */
class CookieTransport implements TokenTransportInterface
{
    /**
     * Create a new CookieTransport.
     *
     * @param ClockInterface $clock
     * @param string $cookieName
     * @param null|int $lifetime The cookie lifetime in seconds for tokens without expiry,
     *   renewed on each commit; null for a cookie until the browser is closed.
     * @param null|string $path
     * @param null|string $domain
     * @param null|bool $secure
     * @param bool $httpOnly
     * @param null|string $sameSite
     */
    public function __construct(
        protected ClockInterface $clock = new SystemClock(),
        protected string $cookieName = 'cart_token',
        protected null|int $lifetime = null,
        protected null|string $path = null,
        protected null|string $domain = null,
        protected null|bool $secure = null,
        protected bool $httpOnly = true,
        protected null|string $sameSite = null,
    ) {}

    /**
     * Returns the cookie name.
     *
     * @return string
     */
    public function cookieName(): string
    {
        return $this->cookieName;
    }

    /**
     * Returns token transport name.
     *
     * @return string
     */
    public function name(): string
    {
        return 'cookie';
    }

    /**
     * Fetch token id from incoming request.
     *
     * @param ServerRequestInterface $request
     * @return null|string
     */
    public function fetchTokenId(ServerRequestInterface $request): null|string
    {
        $value = $request->getAttribute(CookieValuesInterface::class)?->get($this->cookieName());

        return is_string($value) && $value !== '' ? $value : null;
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
        $cookies = $request->getAttribute(CookiesInterface::class);

        if (!$cookies instanceof CookiesInterface) {
            return $response;
        }

        $lifetime = $this->lifetime;

        if (!is_null($token->expiresAt())) {
            $lifetime = max($token->expiresAt()->getTimestamp() - $this->clock->now()->getTimestamp(), 0);
        }

        $cookies->add(
            name: $this->cookieName(),
            value: $token->id(),

            // The duration in seconds until the cookie will expire.
            lifetime: $lifetime,

            // if null (default) it uses default value from factory.
            path: $this->path,

            // if null (default) it uses default value from factory.
            domain: $this->domain,

            // if null (default) it uses default value from factory.
            secure: $this->secure,

            httpOnly: $this->httpOnly,

            // if null (default) it uses default value from factory.
            sameSite: $this->sameSite,
        );

        return $response;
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
        $cookies = $request->getAttribute(CookiesInterface::class);

        if (!$cookies instanceof CookiesInterface) {
            return $response;
        }

        $cookies->clear(name: $this->cookieName());
        return $response;
    }
}