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

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\TokenTransportException;

class TokenTransportExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new TokenTransportException(message: 'Token transport failed');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new TokenTransportException(message: 'Token transport failed', code: 5, previous: $previous);

        $this->assertSame('Token transport failed', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new TokenTransportException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new TokenTransportException(message: 'Token transport failed');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Token transport failed', $e->getMessage());
            return;
        }

        $this->fail('TokenTransportException was not caught by CartExceptionInterface');
    }
}