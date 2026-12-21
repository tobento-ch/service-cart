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

use Tobento\Service\Cart\Token\CanDeleteExpiredTokens;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;

/**
 * A token storage failing to delete the expired tokens, e.g. the database is not reachable.
 */
class FailingTokenStorage extends InMemoryTokenStorage implements CanDeleteExpiredTokens
{
    /**
     * Returns false: deleting the expired tokens failed.
     *
     * @return bool
     */
    public function deleteExpiredTokens(): bool
    {
        return false;
    }
}