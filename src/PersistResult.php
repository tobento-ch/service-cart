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

use Tobento\Service\Cart\Token\CartTokenInterface;

/**
 * The result of persisting the current cart: the token to commit or to remove for the response.
 */
class PersistResult implements PersistResultInterface
{
    /**
     * Create a new PersistResult.
     *
     * @param null|CartTokenInterface $tokenToCommit The token to send to the visitor, null if none.
     * @param null|CartTokenInterface $tokenToRemove The token to remove from the visitor, null if none.
     */
    public function __construct(
        protected null|CartTokenInterface $tokenToCommit = null,
        protected null|CartTokenInterface $tokenToRemove = null,
    ) {}

    /**
     * Returns the token to send to the visitor, e.g. a new one for a new cart, null if none.
     *
     * @return null|CartTokenInterface
     */
    public function tokenToCommit(): null|CartTokenInterface
    {
        return $this->tokenToCommit;
    }

    /**
     * Returns the token to remove from the visitor, e.g. after the order or an unknown token, null if none.
     *
     * @return null|CartTokenInterface
     */
    public function tokenToRemove(): null|CartTokenInterface
    {
        return $this->tokenToRemove;
    }
}