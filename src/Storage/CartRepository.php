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

use Tobento\Service\Repository\Storage\Column;
use Tobento\Service\Repository\Storage\Column\ColumnInterface;
use Tobento\Service\Repository\Storage\Column\ColumnsInterface;
use Tobento\Service\Repository\Storage\StorageRepository;

/**
 * CartRepository: the cart as JSON (see CartInterface::toArray()), its user id and its updated date for queries.
 * Extend it to add columns, e.g. an email and a status for abandoned carts.
 */
class CartRepository extends StorageRepository implements CartRepositoryInterface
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
            new Column\Text('user_id')->type(nullable: true, index: ['name' => 'user_id', 'column' => 'user_id']),
            new Column\Json('cart'),
            new Column\Datetime(name: 'updated_at', type: 'timestamp')->type(index: ['name' => 'updated_at', 'column' => 'updated_at']),
        ];
    }
}