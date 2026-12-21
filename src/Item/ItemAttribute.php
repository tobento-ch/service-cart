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

use Stringable;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Collection\StrictTypedData;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * An attribute of a cart item, e.g. a chosen option (type 'option', key 4, value 67)
 * or an input of the customer (type 'input', key 'domain', value 'example.com').
 */
class ItemAttribute implements ItemAttributeInterface
{
    /**
     * @var TypedDataInterface
     */
    protected TypedDataInterface $meta;

    /**
     * Create a new ItemAttribute.
     *
     * @param string $type The type, e.g. 'option', 'input' or 'data'.
     * @param int|string $key The key, unique per type, e.g. 4 or 'domain'.
     * @param mixed $value The stored value: a scalar, null or an array of those.
     * @param string $name The name for display such as 'Domain'.
     * @param string $displayValue The value for display such as 'example.com'.
     * @param bool $public True if shown to the customer.
     * @param int $priority The display order, higher first.
     * @param bool $storable True if stored with the item and part of its key, false if added when resolving.
     * @param null|PriceInterface $price The surcharge per piece, null if none.
     * @param null|PriceInterface $total The surcharge for the item quantity, null if none.
     * @param null|Stringable $image The image, e.g. a picture of the chosen option, not stored.
     * @param array<array-key, mixed> $meta More information, e.g. ['description' => '...'].
     * @throws InvalidArgumentException If the type or the key is empty, the type has a dot, or the value or the meta not storable.
     */
    public function __construct(
        protected string $type,
        protected int|string $key,
        protected mixed $value,
        protected string $name = '',
        protected string $displayValue = '',
        protected bool $public = false,
        protected int $priority = 0,
        protected bool $storable = true,
        protected null|PriceInterface $price = null,
        protected null|PriceInterface $total = null,
        protected null|Stringable $image = null,
        array $meta = [],
    ) {
        if (trim($type) === '') {
            throw new InvalidArgumentException('Item attribute type must not be empty');
        }

        // the type and the key identify the attribute, e.g. 'input.card.text': the type without a dot, the key may have one.
        if (str_contains($type, '.')) {
            throw new InvalidArgumentException('Item attribute type must not contain a dot');
        }

        if (is_string($key) && trim($key) === '') {
            throw new InvalidArgumentException('Item attribute key must not be empty');
        }

        $this->ensureStorable($value, $type.'.'.$key);
        $this->ensureStorable($meta, $type.'.'.$key.'.meta');
        $this->meta = new StrictTypedData($meta);
    }

    /**
     * Returns the type, e.g. 'option', 'input' or 'data'.
     *
     * @return string
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * Returns the key, unique per type, e.g. 4 or 'domain'.
     *
     * @return int|string
     */
    public function key(): int|string
    {
        return $this->key;
    }

    /**
     * Returns the stored value: a scalar, null or an array of those.
     *
     * @return mixed
     */
    public function value(): mixed
    {
        return $this->value;
    }

    /**
     * Returns the name for display.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns a new instance with the specified name for display.
     *
     * @param string $name
     * @return static
     */
    public function withName(string $name): static
    {
        $new = clone $this;
        $new->name = $name;
        return $new;
    }

    /**
     * Returns the value for display.
     *
     * @return string
     */
    public function displayValue(): string
    {
        return $this->displayValue;
    }

    /**
     * Returns a new instance with the specified value for display.
     *
     * @param string $displayValue
     * @return static
     */
    public function withDisplayValue(string $displayValue): static
    {
        $new = clone $this;
        $new->displayValue = $displayValue;
        return $new;
    }

    /**
     * Returns true if shown to the customer, otherwise false.
     *
     * @return bool
     */
    public function public(): bool
    {
        return $this->public;
    }

    /**
     * Returns a new instance with the specified public state.
     *
     * @param bool $public
     * @return static
     */
    public function withPublic(bool $public = true): static
    {
        $new = clone $this;
        $new->public = $public;
        return $new;
    }

    /**
     * Returns true if stored with the item and part of its key, otherwise false.
     *
     * @return bool
     */
    public function storable(): bool
    {
        return $this->storable;
    }

    /**
     * Returns a new instance with the specified storable state.
     *
     * @param bool $storable
     * @return static
     */
    public function withStorable(bool $storable = true): static
    {
        $new = clone $this;
        $new->storable = $storable;
        return $new;
    }

    /**
     * Returns the priority for the display order, higher first.
     *
     * @return int
     */
    public function priority(): int
    {
        return $this->priority;
    }

    /**
     * Returns a new instance with the specified priority.
     *
     * @param int $priority
     * @return static
     */
    public function withPriority(int $priority): static
    {
        $new = clone $this;
        $new->priority = $priority;
        return $new;
    }

    /**
     * Returns the surcharge per piece, null if none.
     *
     * @return null|PriceInterface
     */
    public function price(): null|PriceInterface
    {
        return $this->price;
    }

    /**
     * Returns a new instance with the specified surcharge per piece.
     *
     * @param null|PriceInterface $price
     * @return static
     */
    public function withPrice(null|PriceInterface $price): static
    {
        $new = clone $this;
        $new->price = $price;
        return $new;
    }

    /**
     * Returns the surcharge for the item quantity, null if none.
     *
     * @return null|PriceInterface
     */
    public function total(): null|PriceInterface
    {
        return $this->total;
    }

    /**
     * Returns a new instance with the specified surcharge for the item quantity.
     *
     * @param null|PriceInterface $total
     * @return static
     */
    public function withTotal(null|PriceInterface $total): static
    {
        $new = clone $this;
        $new->total = $total;
        return $new;
    }

    /**
     * Returns the image, e.g. a picture of the chosen option, null if none. Not stored.
     *
     * @return null|Stringable
     */
    public function image(): null|Stringable
    {
        return $this->image;
    }

    /**
     * Returns a new instance with the specified image.
     *
     * @param null|Stringable $image
     * @return static
     */
    public function withImage(null|Stringable $image): static
    {
        $new = clone $this;
        $new->image = $image;
        return $new;
    }

    /**
     * Returns more information.
     *
     * @return TypedDataInterface
     */
    public function meta(): TypedDataInterface
    {
        return $this->meta;
    }

    /**
     * Returns a new instance with the specified meta, replacing the existing.
     *
     * @param array<array-key, mixed> $meta
     * @return static
     * @throws InvalidArgumentException If the meta is not storable.
     */
    public function withMeta(array $meta): static
    {
        $this->ensureStorable($meta, $this->type().'.'.$this->key().'.meta');

        $new = clone $this;
        $new->meta = $this->meta()->new($meta);
        return $new;
    }

    /**
     * Returns the attribute as array, the prices as PriceInterface::toArray(). Without the image.
     *
     * @return array{type: string, key: int|string, value: mixed, name: string, display_value: string, public: bool, priority: int, storable: bool, price: null|array<string, mixed>, total: null|array<string, mixed>, meta: array<array-key, mixed>}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type(),
            'key' => $this->key(),
            'value' => $this->value(),
            'name' => $this->name(),
            'display_value' => $this->displayValue(),
            'public' => $this->public(),
            'priority' => $this->priority(),
            'storable' => $this->storable(),
            'price' => $this->price()?->toArray(),
            'total' => $this->total()?->toArray(),
            'meta' => $this->meta()->all(),
        ];
    }

    /**
     * Returns the attribute for json, see toArray().
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Ensures the value can be stored: scalar, null or arrays of those.
     *
     * @param mixed $value
     * @param string $name For the exception message.
     * @return void
     */
    protected function ensureStorable(mixed $value, string $name): void
    {
        if (is_array($value)) {
            foreach ($value as $key => $subValue) {
                $this->ensureStorable($subValue, $name.'.'.$key);
            }

            return;
        }

        if (!is_scalar($value) && $value !== null) {
            throw new InvalidArgumentException(sprintf('Item attribute [%s] must be a scalar, null or an array of those', $name));
        }
    }
}