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
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\DimensionsCreateException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;

class DimensionsCreateExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new DimensionsCreateException(message: 'Dimensions must not be negative');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(InvalidArgumentException::class, $exception);
        $this->assertInstanceOf(BaseInvalidArgumentException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new DimensionsCreateException(message: 'Dimensions must not be negative', code: 5, previous: $previous);

        $this->assertSame('Dimensions must not be negative', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new DimensionsCreateException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new DimensionsCreateException(message: 'Dimensions must not be negative');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Dimensions must not be negative', $e->getMessage());
            return;
        }

        $this->fail('DimensionsCreateException was not caught by CartExceptionInterface');
    }
}