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

use Throwable;

/**
 * Thrown by a storage if the cart does not exist, or its stored data is invalid.
 */
class CartNotFoundException extends CartStorageException
{
    /**
     * Create a new CartNotFoundException.
     *
     * @param string $id The cart id.
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     */
    public function __construct(
        protected string $id,
        string $message = '',
        int $code = 0,
        null|Throwable $previous = null,
    ) {
        parent::__construct($message === '' ? sprintf('Cart [%s] not found', $id) : $message, $code, $previous);
    }

    /**
     * Returns the cart id.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }
}