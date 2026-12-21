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

use Tobento\Service\Repository\RepositoryInterface;

/**
 * The stored cart tokens for the repository token storage: the token as JSON in a "token" column by its "id",
 * with its "cart_id" and an "expires_at" date.
 */
interface CartTokenRepositoryInterface extends RepositoryInterface
{
    //
}