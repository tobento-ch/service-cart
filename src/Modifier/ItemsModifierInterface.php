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
 * Changes the items, e.g. adds a gift item or sets a campaign price. Runs before the totals modifiers.
 */
interface ItemsModifierInterface extends ModifierInterface
{
    /**
     * Returns the cart with the modified items, using $cart->items() and $cart->withItems().
     * The totals are not calculated yet.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyItems(CartInterface $cart): CartInterface;
}