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

namespace Tobento\Service\Cart\Fingerprint;

use Tobento\Service\Cart\CartInterface;

/**
 * The fingerprint of a cart, e.g. to check if it changed since it was shown (the order summary):
 * the same content gives the same fingerprint, any change a different one.
 */
interface FingerprintInterface
{
    /**
     * Returns the fingerprint of the cart.
     *
     * @param CartInterface $cart
     * @return string
     */
    public function fingerprint(CartInterface $cart): string;
}