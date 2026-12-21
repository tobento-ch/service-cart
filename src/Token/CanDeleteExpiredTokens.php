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

namespace Tobento\Service\Cart\Token;

/**
 * A token storage able to delete the expired tokens, e.g. by the console command cart:purge.
 */
interface CanDeleteExpiredTokens
{
    /**
     * Deletes all expired tokens.
     *
     * @return bool
     *   True if the tokens were successfully deleted. False if there was an error.
     */
    public function deleteExpiredTokens(): bool;
}