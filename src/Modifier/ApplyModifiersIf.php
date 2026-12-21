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
use Tobento\Service\Cart\Exception\InvalidArgumentException;

/**
 * Applies the modifiers only if the condition matches, e.g. LSVA only for Swiss addresses.
 * The condition is checked in each phase, with the cart at that point.
 *
 * new ApplyModifiersIf(true, $modifier);
 * new ApplyModifiersIf(fn (CartInterface $cart): bool => $cart->data()->string('address.country') === 'CH', $modifier);
 * new ApplyModifiersIf(['data' => 'address.country', 'equals' => 'CH'], $modifier);
 */
class ApplyModifiersIf extends CompositeModifier
{
    /**
     * @var Closure(CartInterface): bool
     */
    protected Closure $condition;

    /**
     * Create a new ApplyModifiersIf.
     *
     * @param bool|callable|array<array-key, mixed> $condition A bool, a callable receiving the cart and returning a bool,
     *   or ['data' => 'address.country', 'equals' => 'CH'] comparing a cart data value strictly.
     * @param ModifierInterface ...$modifiers
     * @throws InvalidArgumentException If the condition is invalid.
     */
    public function __construct(
        bool|callable|array $condition,
        ModifierInterface ...$modifiers,
    ) {
        parent::__construct(...$modifiers);
        $this->condition = $this->createCondition($condition);
    }

    /**
     * Returns the cart modified by the items modifiers if the condition matches, otherwise unchanged.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyItems(CartInterface $cart): CartInterface
    {
        return $this->matches($cart) ? parent::modifyItems($cart) : $cart;
    }

    /**
     * Returns the cart modified by the totals modifiers if the condition matches, otherwise unchanged.
     *
     * @param CartInterface $cart
     * @return CartInterface
     */
    public function modifyTotals(CartInterface $cart): CartInterface
    {
        return $this->matches($cart) ? parent::modifyTotals($cart) : $cart;
    }

    /**
     * Returns true if the condition matches the cart, otherwise false.
     *
     * @param CartInterface $cart
     * @return bool
     */
    public function matches(CartInterface $cart): bool
    {
        return ($this->condition)($cart) === true;
    }

    /**
     * Returns the condition as a closure.
     *
     * @param bool|callable|array<array-key, mixed> $condition
     * @return Closure(CartInterface): bool
     * @throws InvalidArgumentException If the condition is invalid.
     */
    protected function createCondition(bool|callable|array $condition): Closure
    {
        if (is_bool($condition)) {
            return static fn (): bool => $condition;
        }

        if (is_callable($condition)) {
            return Closure::fromCallable($condition);
        }

        $key = $condition['data'] ?? null;

        if (!is_string($key) || trim($key) === '' || !array_key_exists('equals', $condition)) {
            throw new InvalidArgumentException(
                'Condition must be a bool, a callable or an array with a data key and an equals value'
            );
        }

        $equals = $condition['equals'];

        return fn (CartInterface $cart): bool => $cart->data()->get($key) === $equals;
    }
}