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

namespace Tobento\Service\Cart\Fingerprint;

use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * The fingerprint of the content of a cart, as the customer sees it: a hash (sha256) of the added items (ids,
 * item carts, quantities and stored attributes), the calculated item totals, the totals (e.g. the shipping
 * costs), the total and the data of the cart (e.g. the chosen methods). Calculated, so a changed price
 * (e.g. in the backend or an ended discount) changes it too, nothing is stored. Not of the id, the dates
 * or the messages.
 */
class Content implements FingerprintInterface
{
    /**
     * Returns the fingerprint of the cart.
     *
     * @param CartInterface $cart
     * @return string
     */
    public function fingerprint(CartInterface $cart): string
    {
        $content = [
            'items' => $cart->addedItems()->toArray(),
            'item_totals' => array_map($this->price(...), $cart->items()->totals()->all()),
            'totals' => array_map($this->price(...), $cart->totals()->linePrices()->all()),
            'total' => $this->price($cart->total()),
            'data' => $cart->data()->all(),
        ];

        return hash('sha256', json_encode($content, JSON_PARTIAL_OUTPUT_ON_ERROR) ?: '');
    }

    /**
     * Returns the price as the customer sees it: its type, currency, net and gross.
     *
     * @param PriceInterface $price
     * @return array<string, string>
     */
    protected function price(PriceInterface $price): array
    {
        return [
            'type' => $price->type(),
            'currency' => $price->currencyKey(),
            'net' => $price->net()->value(),
            'gross' => $price->gross()->value(),
        ];
    }
}