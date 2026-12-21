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

use LogicException as BaseLogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\LogicException;

class LogicExceptionTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exception = new LogicException(message: 'Logic error');

        $this->assertInstanceOf(CartExceptionInterface::class, $exception);
        $this->assertInstanceOf(BaseLogicException::class, $exception);
    }

    public function testConstructorWithAllParameters()
    {
        $previous = new RuntimeException('previous');

        $exception = new LogicException(message: 'Logic error', code: 5, previous: $previous);

        $this->assertSame('Logic error', $exception->getMessage());
        $this->assertSame(5, $exception->getCode());
        $this->assertSame($previous, $exception->getPrevious());
    }

    public function testDefaultValues()
    {
        $exception = new LogicException();

        $this->assertSame('', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
        $this->assertNull($exception->getPrevious());
    }

    public function testCanBeCaughtByInterface()
    {
        try {
            throw new LogicException(message: 'Logic error');
        } catch (CartExceptionInterface $e) {
            $this->assertSame('Logic error', $e->getMessage());
            return;
        }

        $this->fail('LogicException was not caught by CartExceptionInterface');
    }
}