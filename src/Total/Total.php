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

use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * A total added by a modifier, such as shipping, a fee, a voucher or the rounding.
 */
class Total implements TotalInterface
{
    /**
     * @var LinePricesInterface
     */
    protected LinePricesInterface $linePrices;

    /**
     * Create a new Total.
     *
     * @param string $key Such as 'shipping' or 'voucher.SPRING10'.
     * @param string $title Such as 'Shipping to Switzerland'.
     * @param PriceInterface $price Negative for a discount.
     * @param null|LinePricesInterface $linePrices The line prices for the tax breakdown, null for the price itself.
     * @throws InvalidArgumentException If the key is empty.
     */
    public function __construct(
        protected string $key,
        protected string $title,
        protected PriceInterface $price,
        null|LinePricesInterface $linePrices = null,
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Total key must not be empty');
        }

        $this->linePrices = $linePrices ?? new LinePrices(prices: [$price]);
    }

    /**
     * Returns the key, unique in the cart, such as 'shipping' or 'voucher.SPRING10'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the title for display such as 'Shipping to Switzerland'.
     *
     * @return string
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns the price, negative for a discount.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface
    {
        return $this->price;
    }

    /**
     * Returns the line prices for the tax breakdown, e.g. a voucher split per tax rate.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface
    {
        return $this->linePrices;
    }
}