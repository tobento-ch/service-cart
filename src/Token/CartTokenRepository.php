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

use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\StorageRepository;

/**
 * CartTokenRepository: the token as JSON, by its id, with its cart id and expiry date for queries.
 */
class CartTokenRepository extends StorageRepository implements CartTokenRepositoryInterface
{
    /**
     * Returns the configured columns.
     *
     * @return iterable<ColumnInterface>|ColumnsInterface
     */
    protected function configureColumns(): iterable|ColumnsInterface
    {
        return [
            new Column\Text('id')->type(index: ['primary' => true]),
            new Column\Text('cart_id')->type(index: ['name' => 'cart_id', 'column' => 'cart_id']),
            new Column\Json('token'),
            new Column\Datetime(name: 'expires_at', type: 'timestamp')->type(nullable: true, index: ['name' => 'expires_at', 'column' => 'expires_at']),
        ];
    }
}