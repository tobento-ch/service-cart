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
use Tobento\Service\Money\Price\PriceInterface;

/**
 * A total added by a modifier, such as shipping, a fee, a voucher or the rounding.
 */
class Total implements TotalInterface
{
    /**
     * @var array<int, PriceInterface>
     */
    protected array $prices;

    /**
     * Create a new Total.
     *
     * @param string $key Such as 'shipping' or 'voucher.SPRING10'.
     * @param string $title Such as 'Shipping to Switzerland'.
     * @param PriceInterface $price Negative for a discount.
     * @param null|array<array-key, PriceInterface> $prices The prices for the tax breakdown, null for the price itself.
     * @throws InvalidArgumentException If the key is empty or a price invalid.
     */
    public function __construct(
        protected string $key,
        protected string $title,
        protected PriceInterface $price,
        null|array $prices = null,
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Total key must not be empty');
        }

        if ($prices === null) {
            $this->prices = [$price];
            return;
        }

        $this->prices = [];

        foreach ($prices as $item) {
            if (!$item instanceof PriceInterface) {
                throw new InvalidArgumentException('Total prices must implement PriceInterface');
            }

            $this->prices[] = $item;
        }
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
     * Returns the prices for the tax breakdown, e.g. a voucher allocated per tax rate.
     *
     * @return array<int, PriceInterface>
     */
    public function prices(): array
    {
        return $this->prices;
    }
}