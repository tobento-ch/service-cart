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

use Countable;
use IteratorAggregate;
use Tobento\Service\Message\MessagesInterface;

/**
 * The items dropped when a cart was loaded, as stored, keyed by the item key.
 * Not resolved: e.g. their product is no longer available, so they have no title and no price.
 * The reasons are in messages(), e.g. to show them to the customer.
 *
 * @extends IteratorAggregate<string, ItemInterface>
 */
interface DroppedItemsInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the specified item set by its key, replacing an item with the same key,
     * and the reasons it was dropped added to the messages.
     *
     * @param ItemInterface $item
     * @param null|MessagesInterface $messages The reasons, e.g. ':title is no longer available.'
     * @return static
     */
    public function withItem(ItemInterface $item, null|MessagesInterface $messages = null): static;

    /**
     * Returns true if an item with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the item with the specified key, null if none.
     *
     * @param string $key
     * @return null|ItemInterface
     */
    public function get(string $key): null|ItemInterface;

    /**
     * Returns all items, keyed by the item key.
     *
     * @return array<string, ItemInterface>
     */
    public function all(): array;

    /**
     * Returns the reasons the items were dropped, e.g. ':title is no longer available.'
     *
     * @return MessagesInterface
     */
    public function messages(): MessagesInterface;
}