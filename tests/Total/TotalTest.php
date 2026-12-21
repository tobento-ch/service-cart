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

namespace Tobento\Service\Cart\Test\Total;

use PHPUnit\Framework\TestCase;
use stdClass;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\TotalInterface;
use Tobento\Service\Money\Price\PriceInterface;

class TotalTest extends TestCase
{
    protected function createPrice(string $gross): PriceInterface
    {
        return Factory::createPriceFactory()->createPrice(gross: $gross);
    }

    public function testThatImplementsTotalInterface()
    {
        $this->assertInstanceOf(TotalInterface::class, new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.00')));
    }

    public function testConstructorWithAllParameters()
    {
        // e.g. a voucher allocated per tax rate:
        $price = $this->createPrice(gross: '-10.00');
        $prices = [$this->createPrice(gross: '-6.00'), $this->createPrice(gross: '-4.00')];

        $total = new Total(key: 'voucher.SPRING10', title: 'Voucher SPRING10', price: $price, prices: $prices);

        $this->assertSame('voucher.SPRING10', $total->key());
        $this->assertSame('Voucher SPRING10', $total->title());
        $this->assertSame($price, $total->price());
        $this->assertSame($prices, $total->prices());
    }

    public function testDefaultValues()
    {
        // the prices are the price itself:
        $price = $this->createPrice(gross: '7.00');

        $this->assertSame([$price], new Total(key: 'shipping', title: 'Shipping', price: $price)->prices());
    }

    public function testConstructorWithPricesAsList()
    {
        $prices = ['a' => $this->createPrice(gross: '-6.00'), 'b' => $this->createPrice(gross: '-4.00')];

        $total = new Total(key: 'voucher', title: 'Voucher', price: $this->createPrice(gross: '-10.00'), prices: $prices);

        $this->assertSame([0, 1], array_keys($total->prices()));
    }

    public function testConstructorWithEmptyPrices()
    {
        // near miss of null, an amount without tax such as the rounding, not in the tax breakdown:
        $total = new Total(key: 'rounding', title: 'Rounding difference', price: $this->createPrice(gross: '0.02'), prices: []);

        $this->assertSame([], $total->prices());
        $this->assertSame('0.02', $total->price()->gross()->value());
    }

    public function testConstructorWithEmptyTitle()
    {
        $this->assertSame('', new Total(key: 'rounding', title: '', price: $this->createPrice(gross: '0.02'))->title());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        foreach (['', '  '] as $key) {
            try {
                new Total(key: $key, title: 'Shipping', price: $this->createPrice(gross: '7.00'));
                $this->fail('No exception thrown for "'.$key.'"');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Total key must not be empty', $e->getMessage());
            }
        }
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfPriceOfPricesIsInvalid()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Total prices must implement PriceInterface');

        new Total(key: 'voucher', title: 'Voucher', price: $this->createPrice(gross: '-10.00'), prices: [$this->createPrice(gross: '-6.00'), new stdClass()]);
    }

    public function testKeyMethod()
    {
        $this->assertSame('shipping', new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.00'))->key());
    }

    public function testTitleMethod()
    {
        $this->assertSame('Shipping to Switzerland', new Total(key: 'shipping', title: 'Shipping to Switzerland', price: $this->createPrice(gross: '7.00'))->title());
    }

    public function testPriceMethod()
    {
        // negative for a discount:
        $this->assertSame('-10.00', new Total(key: 'voucher', title: 'Voucher', price: $this->createPrice(gross: '-10.00'))->price()->gross()->value());
    }

    public function testPricesMethod()
    {
        $prices = [$this->createPrice(gross: '-6.00'), $this->createPrice(gross: '-4.00')];

        $this->assertSame($prices, new Total(key: 'voucher', title: 'Voucher', price: $this->createPrice(gross: '-10.00'), prices: $prices)->prices());
    }
}