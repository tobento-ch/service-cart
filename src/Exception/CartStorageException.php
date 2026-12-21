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

namespace Tobento\Service\Cart\Exception;

use RuntimeException;

/**
 * Thrown by a storage if it fails, the base of the cart storage exceptions: a cart not found or expired,
 * or a cart which cannot be stored or deleted, e.g. on a database error.
 * The cause is available as getPrevious().
 */
class CartStorageException extends RuntimeException implements CartExceptionInterface
{
    //
}