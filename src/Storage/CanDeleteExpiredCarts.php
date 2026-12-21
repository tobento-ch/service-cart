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

namespace Tobento\Service\Cart\Storage;

/**
 * A storage able to delete the expired carts, e.g. by the console command cart:purge.
 */
interface CanDeleteExpiredCarts
{
    /**
     * Deletes all expired carts.
     *
     * @return bool
     *   True if the carts were successfully deleted. False if there was an error.
     */
    public function deleteExpiredCarts(): bool;
}