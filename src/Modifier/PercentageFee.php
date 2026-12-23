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

namespace Tobento\Service\Cart\Modifier;

use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceFactoryInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Adds a fee as a percentage of the items and the totals, e.g. LSVA 4.9% of the items and the shipping,
 * or a payment fee of 2% of the total.
 *
 * The fee is calculated from the discounted amounts (what the customer pays). By default the base is
 * the items and all totals added by the modifiers before, so the order of the modifiers decides.
 */
class PercentageFee implements TotalsModifierInterface
{
    /**
     * @var NumberInterface
     */
    protected NumberInterface $percentage;

    /**
     * Create a new PercentageFee.
     *
     * @param string $key The total key, e.g. 'lsva'.
     * @param string $title The total title, e.g. 'LSVA 4.9%'.
     * @param NumberInterface|string|int $percentage Such as '4.9'.
     * @param PriceFactoryInterface $priceFactory The customer's price factory (currency, taxes).
     * @param null|array<int, string> $totals The total keys added to the items for the base,
     *   null for all totals added before, [] for the items only.
     * @param string $of 'net' or 'gross': the amounts the percentage is calculated of.
     * @param null|TaxInterface|int|string $tax The tax of the fee or a tax id, null for no tax.
     * @param null|CurrencyInterface $currency If set, the fee is rounded by the currency if it is the cart currency.
     * @throws InvalidArgumentException If the key is empty, the percentage negative or of is invalid.
     */
    public function __construct(
        protected string $key,
        protected string $title,
        NumberInterface|string|int $percentage,
        protected PriceFactoryInterface $priceFactory,
        protected null|array $totals = null,
        protected string $of = 'net',
        protected null|TaxInterface|int|string $tax = null,
        protected null|CurrencyInterface $currency = null,
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Fee key must not be empty');
        }

        if (!in_array($of, ['net', 'gross'], true)) {
            throw new InvalidArgumentException(sprintf('Fee of [%s] is invalid, use net or gross', $of));
        }

        $this->percentage = new NumberFactory()->createNumber($percentage);

        if ($this->percentage->isNegative()) {
            throw new InvalidArgumentException('Fee percentage must not be negative');
        }
    }

    /**
     * Returns the cart with the fee added as a total, unchanged if the fee is zero.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface
    {
        $base = new Number('0');

        foreach ($this->basePrices($cart) as $price) {
            $base = $base->plus($this->of() === 'net' ? $price->discountNet() : $price->discountGross());
        }

        $fee = $base->multiply($this->percentage())->divide('100');

        if ($fee->isZero()) {
            return $cart;
        }

        $currencyKey = $cart->itemsTotal()->currencyKey();

        $price = $this->of() === 'net'
            ? $this->priceFactory->createPrice(net: $fee, tax: $this->tax(), type: 'fee', currencyKey: $currencyKey)
            : $this->priceFactory->createPrice(gross: $fee, tax: $this->tax(), type: 'fee', currencyKey: $currencyKey);

        $currency = $this->currency();

        if ($currency !== null && $currency->key() === $currencyKey) {
            $price = $this->priceFactory->calculator()->round($price, $currency);
        }

        return $cart->withTotals($cart->totals()->withTotal(new Total($this->key(), $this->title(), $price)));
    }

    /**
     * Returns the total key, e.g. 'lsva'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the total title, e.g. 'LSVA 4.9%'.
     *
     * @return string
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns the percentage, e.g. 4.9.
     *
     * @return NumberInterface
     */
    public function percentage(): NumberInterface
    {
        return $this->percentage;
    }

    /**
     * Returns the total keys added to the items for the base, null for all totals added before, [] for the items only.
     *
     * @return null|array<int, string>
     */
    public function totals(): null|array
    {
        return $this->totals;
    }

    /**
     * Returns 'net' or 'gross': the amounts the percentage is calculated of.
     *
     * @return string
     */
    public function of(): string
    {
        return $this->of;
    }

    /**
     * Returns the tax of the fee or a tax id, null for no tax.
     *
     * @return null|TaxInterface|int|string
     */
    public function tax(): null|TaxInterface|int|string
    {
        return $this->tax;
    }

    /**
     * Returns the currency the fee is rounded by if it is the cart currency, null for no rounding.
     *
     * @return null|CurrencyInterface
     */
    public function currency(): null|CurrencyInterface
    {
        return $this->currency;
    }

    /**
     * Returns the prices the fee is calculated of: the items and the totals.
     *
     * @param CartInterface $cart
     * @return LinePricesInterface
     */
    protected function basePrices(CartInterface $cart): LinePricesInterface
    {
        $totals = $this->totals();

        if ($totals === null) {
            return $cart->items()->totals()->withAdded($cart->totals()->totals());
        }

        $prices = [];

        foreach ($totals as $key) {
            if (is_string($key) && null !== ($total = $cart->totals()->get($key))) {
                $prices[] = $total->price();
            }
        }

        return $cart->items()->totals()->withAdded(new LinePrices(prices: $prices));
    }
}