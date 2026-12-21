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

namespace Tobento\Service\Cart\Test\Modifier;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Modifier\PercentageFee;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Tax;

class PercentageFeeTest extends TestCase
{
    /**
     * Returns a cart with one item per price, calculated with the modifiers.
     *
     * @param array<int, PriceInterface> $prices The item prices, each added once.
     * @param array<int, ModifierInterface> $modifiers
     */
    protected function createCart(array $prices, array $modifiers = []): CartInterface
    {
        $itemCart = new class($prices) extends AbstractItemCart {
            public function __construct(
                private array $prices,
            ) {}

            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                $price = $this->prices[intval($item->id()) - 1];

                return ResolvedItem::fromItem(item: $item, title: 'Pen', price: $price, total: $price);
            }
        };

        $itemCarts = new ItemCarts()->add(key: 'product', itemCart: $itemCart);
        $cart = Factory::createCartFactory(itemCarts: $itemCarts, modifiers: new Modifiers(...$modifiers))->createCart(id: 'a3f9c2');

        foreach (array_keys($prices) as $index) {
            $cart = $cart->withAddedItem(new Item(id: strval($index + 1), cart: 'product'));
        }

        return $cart;
    }

    protected function createPrice(string $gross): PriceInterface
    {
        return Factory::createPriceFactory()->createPrice(gross: $gross);
    }

    /**
     * Returns a modifier adding a total with the specified gross amount, e.g. the shipping.
     */
    protected function createTotal(string $key, string $gross): CallableModifier
    {
        return new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(
                $cart->totals()->withTotal(new Total(key: $key, title: ucfirst($key), price: $this->createPrice(gross: $gross))),
            ),
        );
    }

    protected function createFee(
        string $percentage = '2',
        null|array $totals = null,
        string $of = 'net',
        null|Tax $tax = null,
        null|Currency $currency = null,
    ): PercentageFee {
        return new PercentageFee(
            key: 'payment_fee',
            title: 'Payment fee 2%',
            percentage: $percentage,
            priceFactory: Factory::createPriceFactory(),
            totals: $totals,
            of: $of,
            tax: $tax,
            currency: $currency,
        );
    }

    /**
     * Returns the gross of the fee, null if not added.
     */
    protected function fee(CartInterface $cart): null|string
    {
        return $cart->totals()->get(key: 'payment_fee')?->price()->gross()->value();
    }

    public function testThatImplementsTotalsModifierInterface()
    {
        $this->assertInstanceOf(TotalsModifierInterface::class, $this->createFee());
    }

    public function testConstructorWithAllParameters()
    {
        $tax = new Tax(id: 1, rate: new Number('8.1'));
        $currency = new Currency(key: 'CHF');

        $fee = new PercentageFee(
            key: 'lsva',
            title: 'LSVA 4.9%',
            percentage: '4.9',
            priceFactory: Factory::createPriceFactory(),
            totals: ['shipping'],
            of: 'gross',
            tax: $tax,
            currency: $currency,
        );

        $this->assertSame('lsva', $fee->key());
        $this->assertSame('LSVA 4.9%', $fee->title());
        $this->assertSame('4.9', $fee->percentage()->value());
        $this->assertSame(['shipping'], $fee->totals());
        $this->assertSame('gross', $fee->of());
        $this->assertSame($tax, $fee->tax());
        $this->assertSame($currency, $fee->currency());
    }

    public function testDefaultValues()
    {
        $fee = new PercentageFee(key: 'payment_fee', title: 'Fee', percentage: 2, priceFactory: Factory::createPriceFactory());

        $this->assertSame('2', $fee->percentage()->value());
        // all totals added before:
        $this->assertNull($fee->totals());
        $this->assertSame('net', $fee->of());
        $this->assertNull($fee->tax());
        $this->assertNull($fee->currency());
    }

    public function testConstructorWithTaxId()
    {
        // a tax id of the taxes of the price factory:
        $fee = new PercentageFee(key: 'payment_fee', title: 'Fee', percentage: 2, priceFactory: Factory::createPriceFactory(), tax: 1);

        $this->assertSame(1, $fee->tax());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Fee key must not be empty');

        new PercentageFee(key: ' ', title: 'Fee', percentage: '2', priceFactory: Factory::createPriceFactory());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfOfIsInvalid()
    {
        // near miss, case-sensitive:
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Fee of [Net] is invalid, use net or gross');

        $this->createFee(of: 'Net');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfPercentageIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Fee percentage must not be negative');

        $this->createFee(percentage: '-0.01');
    }

    public function testConstructorThrowsNumberCreateExceptionIfPercentageIsInvalid()
    {
        // thrown by the money service:
        $this->expectException(NumberCreateException::class);

        $this->createFee(percentage: 'two');
    }

    public function testModifyTotalsMethodAddsFee()
    {
        $cart = $this->createCart([$this->createPrice(gross: '4.50'), $this->createPrice(gross: '4.50')], [$this->createFee()]);
        $total = $cart->totals()->get(key: 'payment_fee');

        $this->assertSame('Payment fee 2%', $total?->title());
        $this->assertSame('0.18', $total?->price()->gross()->value());
        $this->assertSame('fee', $total?->price()->type());
        $this->assertSame('9.18', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodWithPercentageAsIntAndNumber()
    {
        $prices = [$this->createPrice(gross: '50.00')];

        $this->assertSame('1', $this->fee($this->createCart($prices, [new PercentageFee(
            key: 'payment_fee',
            title: 'Fee',
            percentage: 2,
            priceFactory: Factory::createPriceFactory(),
        )])));

        $this->assertSame('2.45', $this->fee($this->createCart($prices, [new PercentageFee(
            key: 'payment_fee',
            title: 'Fee',
            percentage: new Number('4.9'),
            priceFactory: Factory::createPriceFactory(),
        )])));
    }

    public function testModifyTotalsMethodDoesNotAddZeroFee()
    {
        // e.g. 0% or an empty cart:
        $this->assertNull($this->createCart([$this->createPrice(gross: '9.00')], [$this->createFee(percentage: '0')])->totals()->get(key: 'payment_fee'));
        $this->assertNull($this->createCart([], [$this->createFee()])->totals()->get(key: 'payment_fee'));
    }

    public function testModifyTotalsMethodWithAllTotalsAddedBefore()
    {
        // e.g. 2% of the items 9.00 and the shipping 7.00:
        $cart = $this->createCart(
            [$this->createPrice(gross: '9.00')],
            [$this->createTotal(key: 'shipping', gross: '7.00'), $this->createFee()],
        );

        $this->assertSame('0.32', $this->fee($cart));
    }

    public function testModifyTotalsMethodWithoutTotalsAddedAfter()
    {
        // near miss, the order of the modifiers decides:
        $cart = $this->createCart(
            [$this->createPrice(gross: '9.00')],
            [$this->createFee(), $this->createTotal(key: 'shipping', gross: '7.00')],
        );

        $this->assertSame('0.18', $this->fee($cart));
    }

    public function testModifyTotalsMethodWithItemsOnly()
    {
        $cart = $this->createCart(
            [$this->createPrice(gross: '9.00')],
            [$this->createTotal(key: 'shipping', gross: '7.00'), $this->createFee(totals: [])],
        );

        $this->assertSame('0.18', $this->fee($cart));
    }

    public function testModifyTotalsMethodWithSpecifiedTotals()
    {
        // the shipping, not the packaging, an unknown key is ignored:
        $cart = $this->createCart(
            [$this->createPrice(gross: '9.00')],
            [
                $this->createTotal(key: 'shipping', gross: '7.00'),
                $this->createTotal(key: 'packaging', gross: '4.00'),
                $this->createFee(totals: ['shipping', 'unknown']),
            ],
        );

        $this->assertSame('0.32', $this->fee($cart));
    }

    public function testModifyTotalsMethodWithNegativeTotal()
    {
        // e.g. a voucher lowers the base:
        $cart = $this->createCart(
            [$this->createPrice(gross: '50.00')],
            [$this->createTotal(key: 'voucher', gross: '-10.00'), $this->createFee()],
        );

        $this->assertSame('0.8', $this->fee($cart));
    }

    public function testModifyTotalsMethodCalculatesOfDiscountedAmounts()
    {
        // what the customer pays:
        $cart = $this->createCart(
            [Factory::createPriceFactory()->createPrice(gross: '60.00', discountGross: '50.00')],
            [$this->createFee()],
        );

        $this->assertSame('1', $this->fee($cart));
    }

    public function testModifyTotalsMethodCalculatesOfNetByDefault()
    {
        // the item net 100.00 and gross 108.10:
        $prices = [Factory::createPriceFactory()->createPrice(net: '100.00', tax: new Tax(id: 1, rate: new Number('8.1')))];

        $this->assertSame('2', $this->fee($this->createCart($prices, [$this->createFee()])));
        $this->assertSame('2.162', $this->fee($this->createCart($prices, [$this->createFee(of: 'gross')])));
    }

    public function testModifyTotalsMethodWithTax()
    {
        // e.g. LSVA with the tax of the goods, the fee net 2.00:
        $cart = $this->createCart(
            [$this->createPrice(gross: '100.00')],
            [$this->createFee(tax: new Tax(id: 1, rate: new Number('8.1')))],
        );

        $price = $cart->totals()->get(key: 'payment_fee')?->price();

        $this->assertSame('2', $price?->net()->value());
        $this->assertSame('2.162', $price?->gross()->value());
    }

    public function testModifyTotalsMethodRoundsByCurrency()
    {
        // 2% of 10.80 is 0.216, rounded to 0.05:
        $prices = [$this->createPrice(gross: '10.80')];
        $currency = new Currency(key: 'CHF', roundingNet: new Number('0.05'), roundingGross: new Number('0.05'));

        $this->assertSame('0.20', $this->fee($this->createCart($prices, [$this->createFee(currency: $currency)])));
        // near misses, without a currency or another currency, not rounded:
        $this->assertSame('0.216', $this->fee($this->createCart($prices, [$this->createFee()])));
        $this->assertSame('0.216', $this->fee($this->createCart($prices, [$this->createFee(currency: new Currency(key: 'EUR'))])));
    }

    public function testModifyTotalsMethodReplacesTotalWithSameKey()
    {
        $cart = $this->createCart(
            [$this->createPrice(gross: '50.00')],
            [$this->createTotal(key: 'payment_fee', gross: '5.00'), $this->createFee()],
        );

        $this->assertSame('Payment fee 2%', $cart->totals()->get(key: 'payment_fee')?->title());
        // the replaced total is part of the base:
        $this->assertSame('1.1', $this->fee($cart));
    }

    public function testPercentageMethodCanBeOverridden()
    {
        // e.g. another percentage by the cart data, the getters are used internally:
        $fee = new class(key: 'payment_fee', title: 'Fee', percentage: '2', priceFactory: Factory::createPriceFactory()) extends PercentageFee {
            public function percentage(): Number
            {
                return new Number('10');
            }
        };

        $this->assertSame('5', $this->fee($this->createCart([$this->createPrice(gross: '50.00')], [$fee])));
    }

    public function testGettersOfModifiersAddedToCart()
    {
        // e.g. show the fee percentage next to the payment method:
        $modifiers = new Modifiers($this->createTotal(key: 'shipping', gross: '7.00'), $this->createFee(percentage: '2'));
        $percentages = [];

        foreach ($modifiers->all() as $modifier) {
            if ($modifier instanceof PercentageFee) {
                $percentages[$modifier->key()] = $modifier->percentage()->value();
            }
        }

        $this->assertSame(['payment_fee' => '2'], $percentages);
    }
}