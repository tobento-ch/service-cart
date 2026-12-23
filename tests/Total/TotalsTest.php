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

use Countable;
use IteratorAggregate;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\TotalInterface;
use Tobento\Service\Cart\Total\Totals;
use Tobento\Service\Cart\Total\TotalsInterface;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceInterface;

class TotalsTest extends TestCase
{
    protected function createPrice(string $gross): PriceInterface
    {
        return Factory::createPriceFactory()->createPrice(gross: $gross);
    }

    /**
     * Returns the shipping 7.00, a voucher -10.00 split per tax rate and the rounding 0.05 without tax, added in this order.
     */
    protected function createTotals(): Totals
    {
        return new Totals(
            new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.00')),
            new Total(
                key: 'voucher.SPRING10',
                title: 'Voucher SPRING10',
                price: $this->createPrice(gross: '-10.00'),
                linePrices: new LinePrices(prices: [$this->createPrice(gross: '-6.00'), $this->createPrice(gross: '-4.00')]),
            ),
            new Total(key: 'rounding', title: 'Rounding difference', price: $this->createPrice(gross: '0.05'), linePrices: new LinePrices()),
        );
    }

    /**
     * Returns the gross amounts of the line prices, keyed like the line prices.
     *
     * @param LinePricesInterface $linePrices
     * @return array<array-key, string>
     */
    protected function gross(LinePricesInterface $linePrices): array
    {
        return array_map(fn (PriceInterface $price): string => $price->gross()->value(), $linePrices->all());
    }

    public function testThatImplementsInterfaces()
    {
        $totals = new Totals();

        $this->assertInstanceOf(TotalsInterface::class, $totals);
        $this->assertInstanceOf(IteratorAggregate::class, $totals);
        $this->assertInstanceOf(Countable::class, $totals);
    }

    public function testConstructorWithTotals()
    {
        $total = new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.00'));

        $this->assertSame(['shipping' => $total], new Totals($total)->all());
    }

    public function testConstructorWithoutTotals()
    {
        $this->assertSame([], new Totals()->all());
    }

    public function testConstructorWithSameKeyKeepsLast()
    {
        $total = new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.00'));
        $sameKeyTotal = new Total(key: 'shipping', title: 'Express shipping', price: $this->createPrice(gross: '15.00'));

        $this->assertSame(['shipping' => $sameKeyTotal], new Totals($total, $sameKeyTotal)->all());
    }

    public function testWithTotalMethodAddsTotal()
    {
        $total = new Total(key: 'payment_fee', title: 'Payment fee', price: $this->createPrice(gross: '0.32'));
        $newTotals = $this->createTotals()->withTotal($total);

        $this->assertSame(['shipping', 'voucher.SPRING10', 'rounding', 'payment_fee'], array_keys($newTotals->all()));
        $this->assertSame($total, $newTotals->get(key: 'payment_fee'));
    }

    public function testWithTotalMethodReturnsNewInstance()
    {
        $totals = $this->createTotals();
        $newTotals = $totals->withTotal(new Total(key: 'payment_fee', title: 'Payment fee', price: $this->createPrice(gross: '0.32')));

        $this->assertNotSame($totals, $newTotals);
        $this->assertFalse($totals->has(key: 'payment_fee'));
    }

    public function testWithTotalMethodReplacesTotalWithSameKey()
    {
        $total = new Total(key: 'shipping', title: 'Express shipping', price: $this->createPrice(gross: '15.00'));
        $newTotals = $this->createTotals()->withTotal($total);

        $this->assertSame($total, $newTotals->get(key: 'shipping'));
        // replaced at its position:
        $this->assertSame(['shipping', 'voucher.SPRING10', 'rounding'], array_keys($newTotals->all()));
    }

    public function testWithoutMethodRemovesTotal()
    {
        $this->assertSame(['shipping', 'rounding'], array_keys($this->createTotals()->without(key: 'voucher.SPRING10')->all()));
    }

    public function testWithoutMethodReturnsNewInstance()
    {
        $totals = $this->createTotals();
        $newTotals = $totals->without(key: 'shipping');

        $this->assertNotSame($totals, $newTotals);
        $this->assertTrue($totals->has(key: 'shipping'));
    }

    public function testWithoutMethodWithUnknownKey()
    {
        // near miss, a key prefix:
        $this->assertSame(3, $this->createTotals()->without(key: 'voucher')->count());
    }

    public function testHasMethodReturnsTrue()
    {
        $this->assertTrue($this->createTotals()->has(key: 'voucher.SPRING10'));
    }

    public function testHasMethodReturnsFalse()
    {
        $totals = $this->createTotals();

        $this->assertFalse($totals->has(key: 'payment_fee'));
        // near misses, a key prefix and case-sensitive:
        $this->assertFalse($totals->has(key: 'voucher'));
        $this->assertFalse($totals->has(key: 'Shipping'));
        $this->assertFalse(new Totals()->has(key: 'shipping'));
    }

    public function testGetMethodReturnsTotal()
    {
        $total = $this->createTotals()->get(key: 'shipping');

        $this->assertInstanceOf(TotalInterface::class, $total);
        $this->assertSame('Shipping', $total?->title());
    }

    public function testGetMethodReturnsNullIfNotExists()
    {
        $this->assertNull($this->createTotals()->get(key: 'payment_fee'));
    }

    public function testAllMethod()
    {
        $all = $this->createTotals()->all();

        $this->assertSame(['shipping', 'voucher.SPRING10', 'rounding'], array_keys($all));
        $this->assertContainsOnlyInstancesOf(TotalInterface::class, $all);
    }

    public function testTotalsMethodReturnsPriceOfEachTotal()
    {
        // one per total, e.g. to sum them, also the rounding:
        $linePrices = $this->createTotals()->totals();

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertSame(['shipping' => '7.00', 'voucher.SPRING10' => '-10.00', 'rounding' => '0.05'], $this->gross($linePrices));
    }

    public function testTotalsMethodIfEmpty()
    {
        $this->assertSame(0, new Totals()->totals()->count());
    }

    public function testLinePricesMethodReturnsLinePricesForTaxBreakdown()
    {
        // the voucher split per tax rate adds two, the rounding without tax none:
        $linePrices = $this->createTotals()->linePrices();

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertSame(['7.00', '-6.00', '-4.00'], $this->gross($linePrices));
    }

    public function testLinePricesMethodWithKeyedLinePrices()
    {
        // the keys of the line prices of a total are not kept, as they may be the same in other totals:
        $totals = new Totals(
            new Total(
                key: 'voucher',
                title: 'Voucher',
                price: $this->createPrice(gross: '-10.00'),
                linePrices: new LinePrices(prices: ['a' => $this->createPrice(gross: '-6.00'), 'b' => $this->createPrice(gross: '-4.00')]),
            ),
        );

        $this->assertSame(['-6.00', '-4.00'], $this->gross($totals->linePrices()));
    }

    public function testLinePricesMethodIfEmpty()
    {
        $this->assertSame(0, new Totals()->linePrices()->count());
    }

    public function testCountMethod()
    {
        $this->assertSame(3, $this->createTotals()->count());
        $this->assertSame(3, count($this->createTotals()));
        $this->assertSame(0, new Totals()->count());
    }

    public function testIteratingTotals()
    {
        $keys = [];

        foreach ($this->createTotals() as $key => $total) {
            $this->assertInstanceOf(TotalInterface::class, $total);
            $keys[] = $key;
        }

        $this->assertSame(['shipping', 'voucher.SPRING10', 'rounding'], $keys);
    }
}