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

use InvalidArgumentException as BaseInvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tobento\Service\Cart\Exception\CartCreateException;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\InvalidArgumentException;

class CartCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new CartCreateException(message: 'Cart id must not be empty');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(BaseInvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new CartCreateException(data: ['id' => ''], message: 'Cart id must not be empty', code: 5, previous: $previous);

        $this->assertSame(['id' => ''], $exception->data());
        $this->assertSame('Cart id must not be empty', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new CartCreateException();

        $this->assertSame([], $exception->data());
        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testDataMethod()
    {
        $data = ['id' => 'a3f9c2', 'created_at' => 'invalid'];

        $this->assertSame($data, new CartCreateException(data: $data)->data());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new CartCreateException(message: 'Cart id must not be empty');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Cart id must not be empty', $e->getMessage());
            return;
        }

        $this->fail('CartCreateException was not caught by CartExceptionInterface');
    }
}