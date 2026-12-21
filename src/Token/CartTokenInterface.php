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

use DateTimeInterface;
use JsonSerializable;

/**
 * The cart token: the access to a cart, e.g. carried in a cookie or a header.
 */
interface CartTokenInterface extends JsonSerializable
{
    /**
     * Returns the token id.
     *
     * @return string
     */
    public function id(): string;

    /**
     * Returns the id of the cart the token gives access to.
     *
     * @return string
     */
    public function cartId(): string;

    /**
     * Returns the class the token was issued by, e.g. the token storage class.
     *
     * @return string
     */
    public function issuedBy(): string;

    /**
     * Returns the point in time the token has been issued.
     *
     * @return DateTimeInterface
     */
    public function issuedAt(): DateTimeInterface;

    /**
     * Returns the point in time after which the token MUST be considered expired.
     *
     * @return null|DateTimeInterface
     */
    public function expiresAt(): null|DateTimeInterface;
}