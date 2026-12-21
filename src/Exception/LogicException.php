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

/**
 * Thrown on a wrong use of the cart, e.g. a modifier of the items stage reading the totals.
 */
class LogicException extends \LogicException implements CartExceptionInterface
{
    //
}