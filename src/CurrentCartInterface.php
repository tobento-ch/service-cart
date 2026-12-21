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

namespace Tobento\Service\Cart;

use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Token\CartTokenInterface;

/**
 * The cart of the current visitor, set on the request by the cart middleware.
 * The cart is stored after the response, see Middleware\Cart.
 */
interface CurrentCartInterface
{
    /**
     * Starts the request with its token id, null if none: without the cart of a previous request,
     * e.g. on a long-running server. The token and the cart are loaded on first use.
     * Used by the cart middleware.
     *
     * @param null|string $tokenId
     * @return void
     */
    public function start(null|string $tokenId): void;

    /**
     * Returns the cart, a new empty cart if the visitor has none yet. A new cart is stored only when saved.
     *
     * @return CartInterface
     */
    public function cart(): CartInterface;

    /**
     * Sets the changed cart, stored after the response.
     *
     * @param CartInterface $cart
     * @return static $this
     */
    public function save(CartInterface $cart): static;

    /**
     * Deletes the cart and its token after the response, e.g. after the order.
     * Afterwards, cart() returns a new empty cart.
     *
     * @return static $this
     */
    public function delete(): static;

    /**
     * Returns the token the cart was found by, null if none.
     *
     * @return null|CartTokenInterface
     */
    public function token(): null|CartTokenInterface;

    /**
     * Persists the cart if it was used: deletes it, or stores a saved cart. Returns the token to commit,
     * new if none or for another cart, and the token to remove, e.g. deleted or unknown.
     * Used by the cart middleware.
     *
     * @return PersistResultInterface
     * @throws CartExceptionInterface If storing or deleting the cart or its token fails.
     */
    public function persist(): PersistResultInterface;
}