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

/**
 * Adds or changes totals, e.g. shipping, fees, promotions or the rounding. Runs after the items modifiers.
 */
interface TotalsModifierInterface extends ModifierInterface
{
    /**
     * Returns the cart with the modified totals, using $cart->totals() and $cart->withTotals().
     * $cart->total() is the total so far, so a rounding modifier is added last.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface;
}