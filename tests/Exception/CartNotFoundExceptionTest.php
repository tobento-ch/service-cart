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
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\CartStorageException;

class CartNotFoundExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new CartNotFoundException(id: 'a3f9c2');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(CartStorageException::class, $exception);
        $this->assertInstanceOf(RuntimeException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new CartNotFoundException(id: 'a3f9c2', message: 'Custom message', code: 5, previous: $previous);

        $this->assertSame('a3f9c2', $exception->id());
        $this->assertSame('Custom message', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testConstructorCreatesMessageIfEmpty()
    {
        $exception = new CartNotFoundException(id: 'a3f9c2');

        $this->assertSame('Cart [a3f9c2] not found', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testIdMethod()
    {
        $this->assertSame('a3f9c2', new CartNotFoundException(id: 'a3f9c2')->id());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new CartNotFoundException(id: 'a3f9c2');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Cart [a3f9c2] not found', $e->getMessage());
            return;
        }

        $this->fail('CartNotFoundException was not caught by CartExceptionInterface');
    }
}