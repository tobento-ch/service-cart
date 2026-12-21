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
use Tobento\Service\Cart\Method\GroupedMethods;
use Tobento\Service\Cart\Method\MethodsInterface;

/**
 * Groups the items requiring shipping by their allowed methods, each group shipped with its own method,
 * e.g. a sofa by forwarder and cushions by post. Without it, the cart allows only the methods all items have in common.
 *
 * Add it as the last items modifier, as it sets the cart's shipping from the final items.
 * Modifiers for all groups (e.g. a method excluded for a postcode) run after it, using
 * $cart->shipping()->methods()->except().
 */
class GroupShippingMethods implements ItemsModifierInterface
{
    /**
     * Modify the items.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyItems(CartInterface $cart): CartInterface
    {
        $grouped = new GroupedMethods();

        foreach ($cart->items() as $item) {
            if (!$item->shipping()->required()) {
                continue;
            }

            $methods = $item->shipping()->methods();
            $grouped = $grouped->withItem($this->group($methods), $item->key(), $methods);
        }

        return $cart->withShipping($cart->shipping()->withMethods($grouped));
    }

    /**
     * Returns the group of the allowed methods, e.g. 'pickup|post', 'all' if all are allowed, 'none' if none.
     * Override it for another grouping, e.g. by the methods available in a shipping service only.
     *
     * @param MethodsInterface $methods The methods the item allows.
     * @return string
     */
    protected function group(MethodsInterface $methods): string
    {
        $allowed = $methods->allowed();

        if ($allowed === null) {
            return 'all';
        }

        if (empty($allowed)) {
            return 'none';
        }

        // the same methods in any order make one group:
        sort($allowed);

        return implode('|', $allowed);
    }
}