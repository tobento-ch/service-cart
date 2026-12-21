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
 * The modifiers of the cart.
 */
interface ModifiersInterface
{
    /**
     * Adds a modifier at the end.
     *
     * @param ModifierInterface $modifier
     * @return static $this
     */
    public function add(ModifierInterface $modifier): static;

    /**
     * Adds a modifier at the beginning.
     *
     * @param ModifierInterface $modifier
     * @return static $this
     */
    public function prepend(ModifierInterface $modifier): static;

    /**
     * Returns the cart modified by the modifiers.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modify(CartInterface $cart): CartInterface;

    /**
     * Returns all modifiers.
     *
     * @return array<int, ModifierInterface>
     */
    public function all(): array;
}