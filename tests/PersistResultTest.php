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

namespace Tobento\Service\Cart\Test;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\PersistResult;
use Tobento\Service\Cart\PersistResultInterface;
use Tobento\Service\Cart\Token\CartToken;

class PersistResultTest extends TestCase
{
    protected function createToken(string $id): CartToken
    {
        return new CartToken(
            id: $id,
            cartId: 'a3f9c2',
            issuedBy: 'storage',
            issuedAt: new DateTimeImmutable('2026-03-01 12:00:00'),
        );
    }

    public function testThatImplementsPersistResultInterface()
    {
        $this->assertInstanceOf(PersistResultInterface::class, new PersistResult());
    }

    public function testConstructorWithAllParameters()
    {
        $tokenToCommit = $this->createToken(id: 'new');
        $tokenToRemove = $this->createToken(id: 'old');

        $result = new PersistResult(tokenToCommit: $tokenToCommit, tokenToRemove: $tokenToRemove);

        $this->assertSame($tokenToCommit, $result->tokenToCommit());
        $this->assertSame($tokenToRemove, $result->tokenToRemove());
    }

    public function testDefaultValues()
    {
        // e.g. the cart was not used:
        $result = new PersistResult();

        $this->assertNull($result->tokenToCommit());
        $this->assertNull($result->tokenToRemove());
    }

    public function testTokenToCommitMethod()
    {
        $token = $this->createToken(id: 'new');
        $result = new PersistResult(tokenToCommit: $token);

        $this->assertSame($token, $result->tokenToCommit());
        $this->assertNull($result->tokenToRemove());
    }

    public function testTokenToRemoveMethod()
    {
        // e.g. after the order:
        $token = $this->createToken(id: 'old');
        $result = new PersistResult(tokenToRemove: $token);

        $this->assertNull($result->tokenToCommit());
        $this->assertSame($token, $result->tokenToRemove());
    }
}