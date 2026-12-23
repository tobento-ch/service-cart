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
use Tobento\Service\Cart\Modifier\RoundTotal;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;

class RoundTotalTest extends TestCase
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
     * Returns a modifier rounding CHF by 0.05.
     */
    protected function createRoundTotal(): RoundTotal
    {
        return new RoundTotal(
            currencies: new Currencies(new Currency(key: 'CHF', roundingNet: new Number('0.05'), roundingGross: new Number('0.05'))),
            calculator: new PriceCalculator(),
        );
    }

    /**
     * Returns the rounding difference, null if not added.
     */
    protected function difference(CartInterface $cart): null|string
    {
        return $cart->totals()->get(key: 'rounding')?->price()->get()->value();
    }

    public function testThatImplementsTotalsModifierInterface()
    {
        $this->assertInstanceOf(TotalsModifierInterface::class, $this->createRoundTotal());
    }

    public function testConstructorWithAllParameters()
    {
        $modifier = new RoundTotal(
            currencies: new Currencies(),
            calculator: new PriceCalculator(),
            title: 'Rounding',
            key: 'cash_rounding',
        );

        $this->assertSame('Rounding', $modifier->title());
        $this->assertSame('cash_rounding', $modifier->key());
    }

    public function testDefaultValues()
    {
        $modifier = new RoundTotal(currencies: new Currencies(), calculator: new PriceCalculator());

        $this->assertSame('Rounding difference', $modifier->title());
        $this->assertSame('rounding', $modifier->key());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Rounding key must not be empty');

        new RoundTotal(currencies: new Currencies(), calculator: new PriceCalculator(), key: ' ');
    }

    public function testModifyTotalsMethodRoundsUp()
    {
        $cart = $this->createCart([$this->createPrice(gross: '9.18')], [$this->createRoundTotal()]);
        $total = $cart->totals()->get(key: 'rounding');

        $this->assertSame('Rounding difference', $total?->title());
        $this->assertSame('0.02', $total?->price()->get()->value());
        $this->assertSame('rounding', $total?->price()->type());
        $this->assertSame('9.20', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodAddsDifferenceWithoutTaxBreakdown()
    {
        // an amount without tax, counted in the total but not in the tax breakdown:
        $cart = $this->createCart([$this->createPrice(gross: '9.18')], [$this->createRoundTotal()]);

        $this->assertSame(0, $cart->totals()->get(key: 'rounding')?->linePrices()->count());
        $this->assertSame(0, $cart->totals()->linePrices()->count());
        $this->assertSame('9.20', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodRoundsDown()
    {
        $cart = $this->createCart([$this->createPrice(gross: '9.12')], [$this->createRoundTotal()]);

        $this->assertSame('-0.02', $this->difference($cart));
        $this->assertSame('9.10', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodRoundsHalfAwayFromZero()
    {
        // near miss, 9.125 is half way:
        $this->assertSame('0.025', $this->difference($this->createCart([$this->createPrice(gross: '9.125')], [$this->createRoundTotal()])));
        $this->assertSame('-0.024', $this->difference($this->createCart([$this->createPrice(gross: '9.124')], [$this->createRoundTotal()])));
    }

    public function testModifyTotalsMethodDoesNotAddZeroDifference()
    {
        $cart = $this->createCart([$this->createPrice(gross: '9.15')], [$this->createRoundTotal()]);

        $this->assertNull($cart->totals()->get(key: 'rounding'));
        $this->assertSame('9.15', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodDoesNotRoundUnknownCurrency()
    {
        // the cart in CHF, the currencies without CHF:
        $modifier = new RoundTotal(
            currencies: new Currencies(new Currency(key: 'EUR', roundingGross: new Number('0.05'))),
            calculator: new PriceCalculator(),
        );

        $this->assertNull($this->createCart([$this->createPrice(gross: '9.18')], [$modifier])->totals()->get(key: 'rounding'));
    }

    public function testModifyTotalsMethodRoundsTotalsAddedBefore()
    {
        // the items 9.00 and the shipping 7.18:
        $shipping = new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(
                $cart->totals()->withTotal(new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.18'))),
            ),
        );

        $cart = $this->createCart([$this->createPrice(gross: '9.00')], [$shipping, $this->createRoundTotal()]);

        $this->assertSame('0.02', $this->difference($cart));
        $this->assertSame('16.20', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodDoesNotRoundTotalsAddedAfter()
    {
        // near miss, add it as the last modifier:
        $shipping = new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(
                $cart->totals()->withTotal(new Total(key: 'shipping', title: 'Shipping', price: $this->createPrice(gross: '7.18'))),
            ),
        );

        $cart = $this->createCart([$this->createPrice(gross: '9.00')], [$this->createRoundTotal(), $shipping]);

        $this->assertNull($cart->totals()->get(key: 'rounding'));
        $this->assertSame('16.18', $cart->total()->get()->value());
    }

    public function testModifyTotalsMethodRoundsByNetStepIfCartUsesNet()
    {
        // a net shop: the net step 0.05, the gross step none:
        $modifier = new RoundTotal(
            currencies: new Currencies(new Currency(key: 'CHF', roundingNet: new Number('0.05'))),
            calculator: new PriceCalculator(),
        );

        $netPrice = new PriceFactory(defaultCurrencyKey: 'CHF', usesGross: false)->createPrice(net: '9.18', gross: '9.92');

        $this->assertSame('0.02', $this->difference($this->createCart([$netPrice], [$modifier])));
        // near miss, a gross shop rounds by the gross step only:
        $this->assertNull($this->createCart([$this->createPrice(gross: '9.18')], [$modifier])->totals()->get(key: 'rounding'));
    }

    public function testModifyTotalsMethodWithCustomKeyAndTitle()
    {
        $modifier = new RoundTotal(
            currencies: new Currencies(new Currency(key: 'CHF', roundingGross: new Number('0.05'))),
            calculator: new PriceCalculator(),
            title: 'Cash rounding',
            key: 'cash_rounding',
        );

        $cart = $this->createCart([$this->createPrice(gross: '9.18')], [$modifier]);

        $this->assertSame('Cash rounding', $cart->totals()->get(key: 'cash_rounding')?->title());
        $this->assertNull($cart->totals()->get(key: 'rounding'));
    }

    public function testKeyMethod()
    {
        $this->assertSame('rounding', $this->createRoundTotal()->key());
    }

    public function testTitleMethod()
    {
        $this->assertSame('Rounding difference', $this->createRoundTotal()->title());
    }
}