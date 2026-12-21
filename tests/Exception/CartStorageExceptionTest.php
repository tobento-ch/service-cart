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
use Tobento\Service\Cart\Exception\CartStorageException;

class CartStorageExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new CartStorageException(message: 'Cart storage failed');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new CartStorageException(message: 'Cart storage failed', code: 5, previous: $previous);

        $this->assertSame('Cart storage failed', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new CartStorageException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new CartStorageException(message: 'Cart storage failed');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Cart storage failed', $e->getMessage());
            return;
        }

        $this->fail('CartStorageException was not caught by CartExceptionInterface');
    }
}