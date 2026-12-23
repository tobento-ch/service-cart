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

namespace Tobento\Service\Cart\Total;

use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * A total added by a modifier, such as shipping, a fee, a voucher or the rounding.
 */
interface TotalInterface
{
    /**
     * Returns the key, unique in the cart, such as 'shipping' or 'voucher.SPRING10'.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns the title for display such as 'Shipping to Switzerland'.
     *
     * @return string
     */
    public function title(): string;

    /**
     * Returns the price, negative for a discount.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface;

    /**
     * Returns the line prices for the tax breakdown, e.g. a voucher split per tax rate.
     * The price itself if not split, none for amounts without tax such as the rounding.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface;
}