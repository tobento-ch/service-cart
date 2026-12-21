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

use JsonSerializable;
use Stringable;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * An attribute of a cart item: a chosen option, an input of the customer or any data of the item cart.
 *
 * The type, key and value of the storable attributes are part of the item key. The display (name, display value,
 * public, priority, surcharge, image and meta) is set by the item cart when resolving. Attributes the item cart adds
 * when resolving, e.g. a surcharge, are not storable, so they are never stored with the item.
 */
interface ItemAttributeInterface extends JsonSerializable
{
    /**
     * Returns the type, e.g. 'option' (a chosen option), 'input' (entered by the customer) or 'data' (internal).
     * Without a dot, as the type and the key identify the attribute, e.g. 'option.4'.
     *
     * @return string
     */
    public function type(): string;

    /**
     * Returns the key, unique per type, e.g. 4 (an option name id) or 'domain'.
     *
     * @return int|string
     */
    public function key(): int|string;

    /**
     * Returns the stored value, e.g. 67 (an option value id) or 'example.com': a scalar, null or an array of those.
     * The value may come from a form or storage: check its type before using it.
     *
     * @return mixed
     */
    public function value(): mixed;

    /**
     * Returns the name for display, e.g. 'Vase' or 'Domain'.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns a new instance with the specified name for display.
     *
     * @param string $name
     * @return static
     */
    public function withName(string $name): static;

    /**
     * Returns the value for display, e.g. 'with' or 'example.com', may have several lines.
     *
     * @return string
     */
    public function displayValue(): string;

    /**
     * Returns a new instance with the specified value for display.
     *
     * @param string $displayValue
     * @return static
     */
    public function withDisplayValue(string $displayValue): static;

    /**
     * Returns true if shown to the customer, e.g. in the cart, the order and its mails, otherwise false.
     *
     * @return bool
     */
    public function public(): bool;

    /**
     * Returns a new instance with the specified public state.
     *
     * @param bool $public
     * @return static
     */
    public function withPublic(bool $public = true): static;

    /**
     * Returns true if stored with the item and part of its key, otherwise false.
     *
     * @return bool
     */
    public function storable(): bool;

    /**
     * Returns a new instance with the specified storable state.
     *
     * @param bool $storable
     * @return static
     */
    public function withStorable(bool $storable = true): static;

    /**
     * Returns the priority for the display order, higher first.
     *
     * @return int
     */
    public function priority(): int;

    /**
     * Returns a new instance with the specified priority.
     *
     * @param int $priority
     * @return static
     */
    public function withPriority(int $priority): static;

    /**
     * Returns the surcharge per piece, null if none.
     *
     * @return null|PriceInterface
     */
    public function price(): null|PriceInterface;

    /**
     * Returns a new instance with the specified surcharge per piece.
     *
     * @param null|PriceInterface $price
     * @return static
     */
    public function withPrice(null|PriceInterface $price): static;

    /**
     * Returns the surcharge for the item quantity, null if none.
     *
     * @return null|PriceInterface
     */
    public function total(): null|PriceInterface;

    /**
     * Returns a new instance with the specified surcharge for the item quantity.
     *
     * @param null|PriceInterface $total
     * @return static
     */
    public function withTotal(null|PriceInterface $total): static;

    /**
     * Returns the image, e.g. a picture of the chosen option, null if none. Not stored.
     *
     * @return null|Stringable
     */
    public function image(): null|Stringable;

    /**
     * Returns a new instance with the specified image.
     *
     * @param null|Stringable $image
     * @return static
     */
    public function withImage(null|Stringable $image): static;

    /**
     * Returns more information, e.g. $attribute->meta()->string('description').
     *
     * @return TypedDataInterface
     */
    public function meta(): TypedDataInterface;

    /**
     * Returns a new instance with the specified meta, replacing the existing.
     *
     * @param array<array-key, mixed> $meta
     * @return static
     * @throws InvalidArgumentException If the meta is not storable.
     */
    public function withMeta(array $meta): static;

    /**
     * Returns the attribute as array, e.g. ['type' => 'input', 'key' => 'domain', 'value' => 'example.com',
     * 'name' => 'Domain', 'display_value' => 'example.com', 'public' => true, 'priority' => 0, 'storable' => true,
     * 'price' => null, 'total' => null, 'meta' => []], the prices as PriceInterface::toArray(). Without the image.
     *
     * @return array{type: string, key: int|string, value: mixed, name: string, display_value: string, public: bool, priority: int, storable: bool, price: null|array<string, mixed>, total: null|array<string, mixed>, meta: array<array-key, mixed>}
     */
    public function toArray(): array;
}