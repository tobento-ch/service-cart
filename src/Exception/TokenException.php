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
use Throwable;
use Tobento\Service\Cart\Token\CartTokenInterface;

/**
 * TokenException
 */
class TokenException extends RuntimeException implements CartExceptionInterface
{
    /**
     * Create a new TokenException.
     *
     * @param string $message
     * @param int $code
     * @param null|Throwable $previous
     * @param null|CartTokenInterface $token
     */
    public function __construct(
        string $message = 'Invalid Token.',
        int $code = 0,
        null|Throwable $previous = null,
        protected null|CartTokenInterface $token = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Returns the token.
     *
     * @return null|CartTokenInterface
     */
    public function token(): null|CartTokenInterface
    {
        return $this->token;
    }
}