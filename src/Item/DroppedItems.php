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

use ArrayIterator;
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;
use Traversable;

/**
 * The items dropped when a cart was loaded, as stored, keyed by the item key.
 */
class DroppedItems implements DroppedItemsInterface
{
    /**
     * @var array<string, ItemInterface>
     */
    protected array $items = [];

    /**
     * @var null|MessagesInterface The reasons the items were dropped, null if none.
     */
    protected null|MessagesInterface $messages = null;

    /**
     * Create a new DroppedItems.
     *
     * @param ItemInterface ...$items
     */
    public function __construct(ItemInterface ...$items)
    {
        foreach ($items as $item) {
            $this->items[$item->key()] = $item;
        }
    }

    /**
     * Returns a new instance with the specified item set by its key, replacing an item with the same key,
     * and the reasons it was dropped added to the messages.
     *
     * @param ItemInterface $item
     * @param null|MessagesInterface $messages The reasons, e.g. ':title is no longer available.'
     * @return static
     */
    public function withItem(ItemInterface $item, null|MessagesInterface $messages = null): static
    {
        $new = clone $this;
        $new->items[$item->key()] = $item;

        // a new instance, as messages are mutable:
        if ($messages !== null) {
            $new->messages = new Messages()->push($this->messages())->push($messages);
        }

        return $new;
    }

    /**
     * Returns true if an item with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    /**
     * Returns the item with the specified key, null if none.
     *
     * @param string $key
     * @return null|ItemInterface
     */
    public function get(string $key): null|ItemInterface
    {
        return $this->items[$key] ?? null;
    }

    /**
     * Returns all items, keyed by the item key.
     *
     * @return array<string, ItemInterface>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Returns the reasons the items were dropped, e.g. ':title is no longer available.'
     *
     * @return MessagesInterface
     */
    public function messages(): MessagesInterface
    {
        return $this->messages ?? new Messages();
    }

    /**
     * Returns the number of items.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Returns an iterator over the items.
     *
     * @return Traversable<string, ItemInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}