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
use JsonSerializable;

/**
 * The attributes of a cart item, unique by type and key, e.g. the shown ones: $attributes->filterPublic()->sortByPriority(),
 * the stored ones: $attributes->filterStorable()->toArray().
 *
 * @extends IteratorAggregate<string, ItemAttributeInterface>
 */
interface ItemAttributesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns the attribute of the specified type and key, null if none.
     *
     * @param string $type
     * @param int|string $key
     * @return null|ItemAttributeInterface
     */
    public function get(string $type, int|string $key): null|ItemAttributeInterface;

    /**
     * Returns true if an attribute of the specified type and key exists, otherwise false.
     *
     * @param string $type
     * @param int|string $key
     * @return bool
     */
    public function has(string $type, int|string $key): bool;

    /**
     * Returns a new instance with the specified attributes added, replacing the ones of the same type and key.
     *
     * @param ItemAttributeInterface ...$attributes
     * @return static
     */
    public function with(ItemAttributeInterface ...$attributes): static;

    /**
     * Returns a new instance without the attribute of the specified type and key.
     *
     * @param string $type
     * @param int|string $key
     * @return static
     */
    public function without(string $type, int|string $key): static;

    /**
     * Returns a new instance with the attributes the callback returns true for.
     *
     * @param callable(ItemAttributeInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance with the attributes of the specified types.
     *
     * @param string ...$types
     * @return static
     */
    public function filterType(string ...$types): static;

    /**
     * Returns a new instance with the public attributes, or the not public ones if false.
     *
     * @param bool $public
     * @return static
     */
    public function filterPublic(bool $public = true): static;

    /**
     * Returns a new instance with the storable attributes, or the not storable ones if false.
     *
     * @param bool $storable
     * @return static
     */
    public function filterStorable(bool $storable = true): static;

    /**
     * Returns a new instance with each attribute replaced by the one the callback returns.
     *
     * @param callable(ItemAttributeInterface): ItemAttributeInterface $callback
     * @return static
     */
    public function map(callable $callback): static;

    /**
     * Returns a new instance sorted by the callback, like usort().
     *
     * @param callable(ItemAttributeInterface, ItemAttributeInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static;

    /**
     * Returns a new instance sorted by the priority, higher first.
     *
     * @return static
     */
    public function sortByPriority(): static;

    /**
     * Returns true if there are no attributes, otherwise false.
     *
     * @return bool
     */
    public function empty(): bool;

    /**
     * Returns all attributes, keyed by type and key, e.g. 'input.domain'.
     *
     * @return array<string, ItemAttributeInterface>
     */
    public function all(): array;

    /**
     * Returns the attributes as list of ItemAttributeInterface::toArray().
     *
     * @return list<array<string, mixed>>
     */
    public function toArray(): array;
}