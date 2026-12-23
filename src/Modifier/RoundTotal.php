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
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\PriceCalculatorInterface;

/**
 * Rounds the cart total by the rounding step of its currency, e.g. CHF 108.13 to 108.15,
 * by adding the difference as a total such as "Rounding difference 0.02".
 *
 * Gross shops round by the currency's gross step, net shops by its net step, see PriceInterface::usesGross().
 * Add it as the last modifier, as it rounds the total so far.
 */
class RoundTotal implements TotalsModifierInterface
{
    /**
     * Create a new RoundTotal.
     *
     * @param CurrenciesInterface $currencies The currencies with their rounding steps; carts in other currencies are not rounded.
     * @param PriceCalculatorInterface $calculator
     * @param string $title The total title, e.g. 'Rounding difference'.
     * @param string $key The total key.
     * @throws InvalidArgumentException If the key is empty.
     */
    public function __construct(
        protected CurrenciesInterface $currencies,
        protected PriceCalculatorInterface $calculator,
        protected string $title = 'Rounding difference',
        protected string $key = 'rounding',
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Rounding key must not be empty');
        }
    }

    /**
     * Returns the cart with the rounding difference added as a total,
     * unchanged if the currency is unknown or the difference is zero.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface
    {
        $total = $cart->total();
        $currency = $this->currencies->get($total->currencyKey());

        if ($currency === null) {
            return $cart;
        }

        $difference = $this->calculator->roundingDifference($total, $currency);

        if ($difference->get()->isZero()) {
            return $cart;
        }

        // an amount without tax, not in the tax breakdown:
        return $cart->withTotals($cart->totals()->withTotal(new Total($this->key(), $this->title(), $difference, linePrices: new LinePrices())));
    }

    /**
     * Returns the total key, e.g. 'rounding'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the total title, e.g. 'Rounding difference'.
     *
     * @return string
     */
    public function title(): string
    {
        return $this->title;
    }
}