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

namespace Tobento\Service\Cart\Test\Fingerprint;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Fingerprint\Content;
use Tobento\Service\Cart\Fingerprint\FingerprintInterface;
use Tobento\Service\Cart\Fingerprint\Fingerprints;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Test\Factory;

class FingerprintsTest extends TestCase
{
    protected function createDataFingerprint(string $key): FingerprintInterface
    {
        return new class($key) implements FingerprintInterface {
            public function __construct(
                protected string $key,
            ) {}

            public function fingerprint(CartInterface $cart): string
            {
                return hash('sha256', $cart->data()->string(key: $this->key));
            }
        };
    }

    public function testThatImplementsFingerprintInterface()
    {
        $this->assertInstanceOf(FingerprintInterface::class, new Fingerprints());
    }

    public function testFingerprintsMethod()
    {
        $content = new Content();
        $dataFingerprint = $this->createDataFingerprint(key: 'stock');

        $fingerprints = new Fingerprints($content, $dataFingerprint);

        $this->assertSame([$content, $dataFingerprint], $fingerprints->fingerprints());
    }

    public function testFingerprintsMethodReturnsEmptyArrayIfNone()
    {
        $this->assertSame([], new Fingerprints()->fingerprints());
    }

    public function testFingerprintMethodReturnsSha256HashOfAllFingerprintsInTheirOrder()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['stock' => '5']);
        $content = new Content();
        $dataFingerprint = $this->createDataFingerprint(key: 'stock');

        $this->assertSame(
            hash('sha256', $content->fingerprint(cart: $cart).':'.$dataFingerprint->fingerprint(cart: $cart)),
            new Fingerprints($content, $dataFingerprint)->fingerprint(cart: $cart),
        );

        // the order counts:
        $this->assertNotSame(
            new Fingerprints($content, $dataFingerprint)->fingerprint(cart: $cart),
            new Fingerprints($dataFingerprint, $content)->fingerprint(cart: $cart),
        );
    }

    public function testFingerprintMethodChangesIfAnyFingerprintChanges()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2', data: ['stock' => '5'])
            ->withAddedItem(item: new Item(id: '1', cart: 'product'));

        $fingerprints = new Fingerprints(new Content(), $this->createDataFingerprint(key: 'stock'));

        // e.g. a changed stock:
        $this->assertNotSame(
            $fingerprints->fingerprint(cart: $cart),
            $fingerprints->fingerprint(cart: $cart->withData(key: 'stock', value: '4')),
        );

        // e.g. an added item:
        $this->assertNotSame(
            $fingerprints->fingerprint(cart: $cart),
            $fingerprints->fingerprint(cart: $cart->withAddedItem(item: new Item(id: '2', cart: 'product'))),
        );
    }

    public function testFingerprintMethodWithoutFingerprints()
    {
        $cart = Factory::createCartFactory()->createCart(id: 'a3f9c2');

        $this->assertSame(hash('sha256', ''), new Fingerprints()->fingerprint(cart: $cart));
    }
}