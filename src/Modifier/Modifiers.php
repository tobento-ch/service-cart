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
 * The modifiers: all items modifiers first, then all totals modifiers, each in the order added.
 */
class Modifiers implements ModifiersInterface
{
    /**
     * @var array<int, ModifierInterface>
     */
    protected array $modifiers = [];

    /**
     * Create a new Modifiers.
     *
     * @param ModifierInterface ...$modifiers
     */
    public function __construct(ModifierInterface ...$modifiers)
    {
        foreach ($modifiers as $modifier) {
            $this->add($modifier);
        }
    }

    /**
     * Adds a modifier at the end.
     *
     * @param ModifierInterface $modifier
     * @return static $this
     */
    public function add(ModifierInterface $modifier): static
    {
        $this->modifiers[] = $modifier;
        return $this;
    }

    /**
     * Adds a modifier at the beginning.
     *
     * @param ModifierInterface $modifier
     * @return static $this
     */
    public function prepend(ModifierInterface $modifier): static
    {
        array_unshift($this->modifiers, $modifier);
        return $this;
    }

    /**
     * Returns the cart modified by all items modifiers, then by all totals modifiers, each in the order added.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modify(CartInterface $cart): CartInterface
    {
        foreach ($this->all() as $modifier) {
            if ($modifier instanceof ItemsModifierInterface) {
                $cart = $modifier->modifyItems($cart);
            }
        }

        foreach ($this->all() as $modifier) {
            if ($modifier instanceof TotalsModifierInterface) {
                $cart = $modifier->modifyTotals($cart);
            }
        }

        return $cart;
    }

    /**
     * Returns all modifiers in the order added.
     *
     * @return array<int, ModifierInterface>
     */
    public function all(): array
    {
        return $this->modifiers;
    }
}