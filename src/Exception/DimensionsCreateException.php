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
 * Thrown if dimensions cannot be created, e.g. from invalid stored data. The cause is the previous exception.
 */
class DimensionsCreateException extends InvalidArgumentException
{
    //
}