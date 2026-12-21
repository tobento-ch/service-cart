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

namespace Tobento\Service\Cart\Item;

/**
 * Creates items from raw data such as the add form or a stored cart.
 */
interface ItemFactoryInterface
{
    /**
     * Create a new item from the specified data.
     *
     * @param array<array-key, mixed> $data Such as ['id' => '222', 'cart' => 'default', 'quantity' => '3',
     *     'attributes' => ['option' => [4 => 67], 'input' => ['card_text' => '...']]], the attributes by type and key
     *     from a form, or as stored: a list of ItemAttributeInterface::toArray(), see ItemInterface::toArray().
     * @return null|ItemInterface Null if the data is invalid or the item cart does not exist.
     */
    public function createItemFromArray(array $data): null|ItemInterface;
}