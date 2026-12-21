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

namespace Tobento\Service\Cart\Test\Token;

use DateTimeImmutable;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CartTokenInterface;

class CartTokenTest extends TestCase
{
    protected function createToken(null|DateTimeImmutable $expiresAt = null): CartToken
    {
        return new CartToken(
            id: 'token-1',
            cartId: 'a3f9c2',
            issuedBy: 'inmemory',
            issuedAt: new DateTimeImmutable('2026-03-01 12:00:00 UTC'),
            expiresAt: $expiresAt,
        );
    }

    public function testThatImplementsInterfaces()
    {
        $token = $this->createToken();

        $this->assertInstanceOf(CartTokenInterface::class, $token);
        $this->assertInstanceOf(JsonSerializable::class, $token);
    }

    public function testConstructorWithAllParameters()
    {
        $issuedAt = new DateTimeImmutable('2026-03-01 12:00:00 UTC');
        $expiresAt = new DateTimeImmutable('2026-04-01 12:00:00 UTC');

        $token = new CartToken(id: 'token-1', cartId: 'a3f9c2', issuedBy: 'inmemory', issuedAt: $issuedAt, expiresAt: $expiresAt);

        $this->assertSame('token-1', $token->id());
        $this->assertSame('a3f9c2', $token->cartId());
        $this->assertSame('inmemory', $token->issuedBy());
        $this->assertSame($issuedAt, $token->issuedAt());
        $this->assertSame($expiresAt, $token->expiresAt());
    }

    public function testDefaultValues()
    {
        // no expiry:
        $this->assertNull($this->createToken()->expiresAt());
    }

    public function testIdMethod()
    {
        $this->assertSame('token-1', $this->createToken()->id());
    }

    public function testWithIdMethodReturnsNewInstance()
    {
        // e.g. the id given to the visitor, while the hash is stored:
        $token = $this->createToken();
        $newToken = $token->withId(id: 'token-2');

        $this->assertNotSame($token, $newToken);
        $this->assertSame('token-1', $token->id());
        $this->assertSame('token-2', $newToken->id());
        $this->assertSame('a3f9c2', $newToken->cartId());
    }

    public function testCartIdMethod()
    {
        $this->assertSame('a3f9c2', $this->createToken()->cartId());
    }

    public function testIssuedByMethod()
    {
        $this->assertSame('inmemory', $this->createToken()->issuedBy());
    }

    public function testIssuedAtMethod()
    {
        $this->assertSame('2026-03-01 12:00:00', $this->createToken()->issuedAt()->format('Y-m-d H:i:s'));
    }

    public function testExpiresAtMethod()
    {
        $expiresAt = new DateTimeImmutable('2026-04-01 12:00:00 UTC');

        $this->assertSame($expiresAt, $this->createToken(expiresAt: $expiresAt)->expiresAt());
    }

    public function testJsonSerializeMethod()
    {
        $token = $this->createToken(expiresAt: new DateTimeImmutable('2026-04-01 12:00:00 UTC'));

        // the dates as timestamps:
        $this->assertSame(
            ['id' => 'token-1', 'cartId' => 'a3f9c2', 'issuedBy' => 'inmemory', 'issuedAt' => 1772366400, 'expiresAt' => 1775044800],
            $token->jsonSerialize(),
        );
    }

    public function testJsonSerializeMethodWithoutExpiry()
    {
        $this->assertNull($this->createToken()->jsonSerialize()['expiresAt']);
    }

    public function testFromArrayMethod()
    {
        $token = $this->createToken(expiresAt: new DateTimeImmutable('2026-04-01 12:00:00 UTC'));
        $storedToken = CartToken::fromArray(data: $token->jsonSerialize());

        $this->assertSame($token->jsonSerialize(), $storedToken->jsonSerialize());
        $this->assertInstanceOf(DateTimeImmutable::class, $storedToken->issuedAt());
        $this->assertSame(1772366400, $storedToken->issuedAt()->getTimestamp());
        $this->assertSame(1775044800, $storedToken->expiresAt()?->getTimestamp());
    }

    public function testFromArrayMethodWithoutExpiry()
    {
        $this->assertNull(CartToken::fromArray(data: $this->createToken()->jsonSerialize())->expiresAt());
    }

    public function testFromJsonStringMethod()
    {
        $token = $this->createToken(expiresAt: new DateTimeImmutable('2026-04-01 12:00:00 UTC'));
        $storedToken = CartToken::fromJsonString(json: json_encode($token) ?: '');

        $this->assertSame($token->jsonSerialize(), $storedToken->jsonSerialize());
    }

    public function testFromArrayMethodIgnoresOtherKeys()
    {
        $data = [...$this->createToken()->jsonSerialize(), 'other' => 'value'];

        $this->assertSame('token-1', CartToken::fromArray(data: $data)->id());
    }

    public function testFromArrayMethodWithEmptyIssuedBy()
    {
        $data = [...$this->createToken()->jsonSerialize(), 'issuedBy' => ''];

        $this->assertSame('', CartToken::fromArray(data: $data)->issuedBy());
    }

    public function testFromArrayMethodThrowsInvalidArgumentExceptionIfDataIsInvalid()
    {
        $valid = $this->createToken()->jsonSerialize();
        $invalid = [
            'empty' => [],
            'id missing' => [...$valid, 'id' => null],
            'id empty' => [...$valid, 'id' => ''],
            'id int' => [...$valid, 'id' => 1],
            'cart id empty' => [...$valid, 'cartId' => ''],
            'issued at missing' => [...$valid, 'issuedAt' => null],
            'issued at string' => [...$valid, 'issuedAt' => '1772366400'],
            'expires at string' => [...$valid, 'expiresAt' => 'never'],
        ];

        foreach ($invalid as $name => $data) {
            try {
                CartToken::fromArray(data: $data);
                $this->fail('No exception thrown for '.$name);
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Invalid cart token data', $e->getMessage(), $name);
            }
        }
    }

    public function testFromArrayMethodWithZeroTimestamp()
    {
        // near miss of missing, a stored 0 is a valid timestamp:
        $data = [...$this->createToken()->jsonSerialize(), 'issuedAt' => 0];

        $this->assertSame(0, CartToken::fromArray(data: $data)->issuedAt()->getTimestamp());
    }

    public function testFromJsonStringMethodThrowsInvalidArgumentExceptionIfJsonIsInvalid()
    {
        foreach (['', 'not json', '"token"', '1'] as $json) {
            try {
                CartToken::fromJsonString(json: $json);
                $this->fail('No exception thrown for '.$json);
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Invalid cart token JSON', $e->getMessage());
            }
        }
    }

    public function testFromJsonStringMethodThrowsInvalidArgumentExceptionIfDataIsInvalid()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid cart token data');

        CartToken::fromJsonString(json: '{"id":"token-1"}');
    }
}