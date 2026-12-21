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

namespace Tobento\Service\Cart\Test\Exception;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\InvalidTokenException;
use Tobento\Service\Cart\Exception\TokenException;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Token\CartToken;

class TokenExpiredExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new TokenExpiredException();

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidTokenException::class, $exception);
        $this->assertInstanceOf(TokenException::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');
        $token = new CartToken(id: 'token-id', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: new DateTimeImmutable('2026-03-01 12:00:00'));

        $exception = new TokenExpiredException(message: 'Custom message', code: 5, previous: $previous, token: $token);

        $this->assertSame('Custom message', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
        $this->assertSame($token, $exception->token());
    }

    public function testDefaultValues()
    {
        $exception = new TokenExpiredException();

        $this->assertSame('Invalid Token.', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
        $this->assertNull($exception->token());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new TokenExpiredException(message: 'Custom message');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Custom message', $e->getMessage());
            return;
        }

        $this->fail('TokenExpiredException was not caught by CartExceptionInterface');
    }
}