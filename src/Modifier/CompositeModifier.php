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
 * Groups modifiers into one, e.g. all shipping rules of a shop.
 *
 * The items modifiers run at the position of the composite in the items phase,
 * the totals modifiers at its position in the totals phase, each in the order given.
 */
class CompositeModifier implements ItemsModifierInterface, TotalsModifierInterface
{
    /**
     * @var array<int, ModifierInterface>
     */
    protected array $modifiers = [];

    /**
     * Create a new CompositeModifier.
     *
     * @param ModifierInterface ...$modifiers
     */
    public function __construct(ModifierInterface ...$modifiers)
    {
        $this->modifiers = array_values($modifiers);
    }

    /**
     * Returns the cart modified by the items modifiers, in the order given.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyItems(CartInterface $cart): CartInterface
    {
        foreach ($this->modifiers() as $modifier) {
            if ($modifier instanceof ItemsModifierInterface) {
                $cart = $modifier->modifyItems($cart);
            }
        }

        return $cart;
    }

    /**
     * Returns the cart modified by the totals modifiers, in the order given.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface
    {
        foreach ($this->modifiers() as $modifier) {
            if ($modifier instanceof TotalsModifierInterface) {
                $cart = $modifier->modifyTotals($cart);
            }
        }

        return $cart;
    }

    /**
     * Returns the modifiers in the order given.
     *
     * @return array<int, ModifierInterface>
     */
    public function modifiers(): array
    {
        return $this->modifiers;
    }
}