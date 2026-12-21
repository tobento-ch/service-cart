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

namespace Tobento\Service\Cart\Test\Mock;

use Tobento\Service\Cart\Storage\CanDeleteExpiredCarts;
use Tobento\Service\Cart\Storage\InMemoryStorage;

/**
 * A storage failing to delete the expired carts, e.g. the database is not reachable.
 */
class FailingStorage extends InMemoryStorage implements CanDeleteExpiredCarts
{
    /**
     * Returns false: deleting the expired carts failed.
     *
     * @return bool
     */
    public function deleteExpiredCarts(): bool
    {
        return false;
    }
}