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

use Closure;
use Tobento\Service\Cart\CartInterface;

/**
 * A modifier from callables, e.g. for a small shop rule without its own class.
 * Each callable receives the cart and returns the modified cart.
 *
 * new CallableModifier(totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(...));
 */
class CallableModifier implements ItemsModifierInterface, TotalsModifierInterface
{
    /**
     * @var null|Closure(CartInterface): CartInterface
     */
    protected null|Closure $items = null;

    /**
     * @var null|Closure(CartInterface): CartInterface
     */
    protected null|Closure $totals = null;

    /**
     * Create a new CallableModifier.
     *
     * @param null|callable(CartInterface): CartInterface $items Runs in the items phase, null for none.
     * @param null|callable(CartInterface): CartInterface $totals Runs in the totals phase, null for none.
     */
    public function __construct(
        null|callable $items = null,
        null|callable $totals = null,
    ) {
        $this->items = $items === null ? null : Closure::fromCallable($items);
        $this->totals = $totals === null ? null : Closure::fromCallable($totals);
    }

    /**
     * Returns the cart modified by the items callable, unchanged if none.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyItems(CartInterface $cart): CartInterface
    {
        return $this->items === null ? $cart : ($this->items)($cart);
    }

    /**
     * Returns the cart modified by the totals callable, unchanged if none.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface
    {
        return $this->totals === null ? $cart : ($this->totals)($cart);
    }
}