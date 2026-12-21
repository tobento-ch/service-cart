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

namespace Tobento\Service\Cart\Payment;

use Tobento\Service\Cart\Method\MethodsInterface;

/**
 * The payment an item or the cart allows: only keys, the real methods are in a payment service.
 *
 * On an item: set by its item cart, restricted by items modifiers.
 * On the cart: merged from all items after the modifiers, required if the total is above zero.
 */
interface PaymentInterface
{
    /**
     * Returns true if a payment is required, false e.g. for a cart with a total of zero.
     *
     * @return bool
     */
    public function required(): bool;

    /**
     * Returns a new instance with the specified required state.
     *
     * @param bool $required
     * @return static
     */
    public function withRequired(bool $required): static;

    /**
     * Returns the allowed methods.
     *
     * @return MethodsInterface
     */
    public function methods(): MethodsInterface;

    /**
     * Returns a new instance with the specified methods.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function withMethods(MethodsInterface $methods): static;

    /**
     * Returns true if the specified method is allowed, otherwise false.
     *
     * @param string $method Such as 'invoice'.
     * @return bool
     */
    public function allows(string $method): bool;

    /**
     * Returns a new instance merged with the specified payment, e.g. of another item:
     * methods merged. The required state is kept.
     *
     * @param PaymentInterface $payment
     * @return static
     */
    public function merge(PaymentInterface $payment): static;
}