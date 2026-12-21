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
use Traversable;

/**
 * The attributes of a cart item, unique by type and key.
 */
class ItemAttributes implements ItemAttributesInterface
{
    /**
     * @var array<string, ItemAttributeInterface> Keyed by type and key, e.g. 'input.domain'.
     */
    protected array $attributes = [];

    /**
     * Create a new ItemAttributes.
     *
     * @param ItemAttributeInterface ...$attributes
     */
    public function __construct(
        ItemAttributeInterface ...$attributes,
    ) {
        foreach ($attributes as $attribute) {
            $this->attributes[$this->id($attribute->type(), $attribute->key())] = $attribute;
        }
    }

    /**
     * Returns the attribute of the specified type and key, null if none.
     *
     * @param string $type
     * @param int|string $key
     * @return null|ItemAttributeInterface
     */
    public function get(string $type, int|string $key): null|ItemAttributeInterface
    {
        return $this->attributes[$this->id($type, $key)] ?? null;
    }

    /**
     * Returns true if an attribute of the specified type and key exists, otherwise false.
     *
     * @param string $type
     * @param int|string $key
     * @return bool
     */
    public function has(string $type, int|string $key): bool
    {
        return isset($this->attributes[$this->id($type, $key)]);
    }

    /**
     * Returns a new instance with the specified attributes added, replacing the ones of the same type and key.
     *
     * @param ItemAttributeInterface ...$attributes
     * @return static
     */
    public function with(ItemAttributeInterface ...$attributes): static
    {
        $new = clone $this;

        foreach ($attributes as $attribute) {
            $new->attributes[$this->id($attribute->type(), $attribute->key())] = $attribute;
        }

        return $new;
    }

    /**
     * Returns a new instance without the attribute of the specified type and key.
     *
     * @param string $type
     * @param int|string $key
     * @return static
     */
    public function without(string $type, int|string $key): static
    {
        $new = clone $this;
        unset($new->attributes[$this->id($type, $key)]);
        return $new;
    }

    /**
     * Returns a new instance with the attributes the callback returns true for.
     *
     * @param callable(ItemAttributeInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->attributes = array_filter($this->attributes, $callback);
        return $new;
    }

    /**
     * Returns a new instance with the attributes of the specified types.
     *
     * @param string ...$types
     * @return static
     */
    public function filterType(string ...$types): static
    {
        return $this->filter(fn (ItemAttributeInterface $attribute): bool => in_array($attribute->type(), $types, true));
    }

    /**
     * Returns a new instance with the public attributes, or the not public ones if false.
     *
     * @param bool $public
     * @return static
     */
    public function filterPublic(bool $public = true): static
    {
        return $this->filter(fn (ItemAttributeInterface $attribute): bool => $attribute->public() === $public);
    }

    /**
     * Returns a new instance with the storable attributes, or the not storable ones if false.
     *
     * @param bool $storable
     * @return static
     */
    public function filterStorable(bool $storable = true): static
    {
        return $this->filter(fn (ItemAttributeInterface $attribute): bool => $attribute->storable() === $storable);
    }

    /**
     * Returns a new instance with each attribute replaced by the one the callback returns.
     * The attributes keep their place, even if the callback changes the type or key.
     *
     * @param callable(ItemAttributeInterface): ItemAttributeInterface $callback
     * @return static
     */
    public function map(callable $callback): static
    {
        $attributes = [];

        foreach ($this->attributes as $attribute) {
            $attributes[] = $callback($attribute);
        }

        return new static(...$attributes);
    }

    /**
     * Returns a new instance sorted by the callback, like usort().
     *
     * @param callable(ItemAttributeInterface, ItemAttributeInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static
    {
        $new = clone $this;
        uasort($new->attributes, $callback);
        return $new;
    }

    /**
     * Returns a new instance sorted by the priority, higher first.
     *
     * @return static
     */
    public function sortByPriority(): static
    {
        return $this->sort(fn (ItemAttributeInterface $a, ItemAttributeInterface $b): int => $b->priority() <=> $a->priority());
    }

    /**
     * Returns true if there are no attributes, otherwise false.
     *
     * @return bool
     */
    public function empty(): bool
    {
        return empty($this->attributes);
    }

    /**
     * Returns all attributes, keyed by type and key, e.g. 'input.domain'.
     *
     * @return array<string, ItemAttributeInterface>
     */
    public function all(): array
    {
        return $this->attributes;
    }

    /**
     * Returns the attributes as list of ItemAttributeInterface::toArray().
     *
     * @return list<array<string, mixed>>
     */
    public function toArray(): array
    {
        $array = [];

        foreach ($this->attributes as $attribute) {
            $array[] = $attribute->toArray();
        }

        return $array;
    }

    /**
     * Returns the attributes for json, see toArray().
     *
     * @return list<array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of attributes.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->attributes);
    }

    /**
     * Returns an iterator for the attributes.
     *
     * @return Traversable<string, ItemAttributeInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->attributes);
    }

    /**
     * Returns the id of an attribute in the collection: type and key, e.g. 'input.domain'.
     *
     * @param string $type
     * @param int|string $key
     * @return string
     */
    protected function id(string $type, int|string $key): string
    {
        return $type.'.'.$key;
    }
}