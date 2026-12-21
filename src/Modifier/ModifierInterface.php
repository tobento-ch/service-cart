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

/**
 * A cart modifier. Implement ItemsModifierInterface and/or TotalsModifierInterface.
 *
 * The cart runs all items modifiers first, then all totals modifiers, each in the order added.
 * A modifier may add cart messages with $cart->messages()->add().
 */
interface ModifierInterface
{
    //
}