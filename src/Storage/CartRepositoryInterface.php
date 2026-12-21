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

use Tobento\Service\Repository\RepositoryInterface;

/**
 * The stored carts for the repository storage: the cart as JSON in a "cart" column by its "id",
 * with its "user_id" and an "updated_at" date for the expiry.
 */
interface CartRepositoryInterface extends RepositoryInterface
{
    //
}