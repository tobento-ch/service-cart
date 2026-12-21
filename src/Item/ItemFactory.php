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

use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Collection\StrictTypedData;

/**
 * Creates items from raw data such as the add form or a stored cart.
 *
 * Checks the format and that the item cart of the key exists. The item cart checks everything else when adding.
 * Returns null for invalid data, e.g. a broken or manipulated form: the caller decides what to tell the customer.
 */
class ItemFactory implements ItemFactoryInterface
{
    /**
     * Create a new ItemFactory.
     *
     * @param ItemCartsInterface $itemCarts
     */
    public function __construct(
        protected ItemCartsInterface $itemCarts,
    ) {}

    /**
     * Create a new item from the specified data.
     *
     * @param array<array-key, mixed> $data Such as ['id' => '222', 'cart' => 'default', 'quantity' => '3',
     *     'attributes' => ['option' => [4 => 67], 'input' => ['card_text' => '...']]], the attributes by type and key
     *     from a form, or as stored: a list of ItemAttributeInterface::toArray(), see ItemInterface::toArray().
     * @return null|ItemInterface Null if the data is invalid or the item cart does not exist.
     */
    public function createItemFromArray(array $data): null|ItemInterface
    {
        try {
            return $this->createItem($data);
        } catch (InvalidArgumentException $e) {
            $this->invalidData(data: $data, exception: $e);
            return null;
        }
    }

    /**
     * Called if the data is invalid, e.g. extend to log the reason.
     *
     * @param array<array-key, mixed> $data
     * @param InvalidArgumentException $exception With the reason as message.
     * @return void
     */
    protected function invalidData(array $data, InvalidArgumentException $exception): void
    {
        //
    }

    /**
     * Returns the created item.
     *
     * @param array<array-key, mixed> $data
     * @return ItemInterface
     * @throws InvalidArgumentException If the data is invalid or the item cart does not exist.
     */
    protected function createItem(array $data): ItemInterface
    {
        return new Item(
            id: $this->verifyId($data['id'] ?? null),
            cart: $this->verifyCart($data['cart'] ?? null),
            quantity: $this->verifyQuantity($data['quantity'] ?? 1),
            attributes: $this->createAttributes($data['attributes'] ?? []),
        );
    }

    /**
     * Returns the verified id.
     *
     * @param mixed $id
     * @return string
     * @throws InvalidArgumentException If invalid.
     */
    protected function verifyId(mixed $id): string
    {
        if (is_int($id) && $id > 0) {
            return strval($id);
        }

        if (!is_string($id) || trim($id) === '') {
            throw new InvalidArgumentException('Item id must be a positive int or a non-empty string');
        }

        if (strlen($id) > 191) {
            throw new InvalidArgumentException('Item id must not be longer than 191 characters');
        }

        return trim($id);
    }

    /**
     * Returns the verified key of the item cart, it must exist.
     *
     * @param mixed $cart
     * @return string
     * @throws InvalidArgumentException If invalid or the item cart does not exist.
     */
    protected function verifyCart(mixed $cart): string
    {
        if (!is_string($cart) || trim($cart) === '') {
            throw new InvalidArgumentException('Item cart must be a non-empty string');
        }

        if (!$this->itemCarts->has($cart)) {
            throw new InvalidArgumentException(sprintf('Item cart [%s] does not exist', $cart));
        }

        return $cart;
    }

    /**
     * Returns the verified quantity.
     *
     * @param mixed $quantity An int or an int string from a form.
     * @return int
     * @throws InvalidArgumentException If invalid.
     */
    protected function verifyQuantity(mixed $quantity): int
    {
        if (is_int($quantity) || is_string($quantity)) {
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
        }

        if (!is_int($quantity)) {
            throw new InvalidArgumentException('Item quantity must be an int or an int string');
        }

        if ($quantity < 1) {
            throw new InvalidArgumentException('Item quantity must be at least 1');
        }

        return $quantity;
    }

    /**
     * Returns the attributes created from a form: their values by type and key, e.g. ['input' => ['domain' => 'example.com']],
     * or as stored: a list of ItemAttributeInterface::toArray(). Only the format is checked, the item cart checks
     * the attributes when adding.
     *
     * @param mixed $attributes
     * @return ItemAttributesInterface
     * @throws InvalidArgumentException If invalid.
     */
    protected function createAttributes(mixed $attributes): ItemAttributesInterface
    {
        if (!is_array($attributes)) {
            throw new InvalidArgumentException('Item attributes must be an array');
        }

        $created = [];

        foreach ($attributes as $index => $values) {
            if (!is_array($values)) {
                throw new InvalidArgumentException(sprintf('Item attributes [%s] must be an array', $index));
            }

            if (is_int($index)) {
                $created[] = $this->createStoredAttribute($values);
                continue;
            }

            foreach ($values as $key => $value) {
                // throws if the type or key is invalid, or the value not storable:
                $created[] = new ItemAttribute(type: $index, key: $key, value: $value);
            }
        }

        return new ItemAttributes(...$created);
    }

    /**
     * Returns the attribute created from its stored array, see ItemAttributeInterface::toArray().
     * The prices are not created, the item cart sets them when resolving.
     *
     * @param array<array-key, mixed> $attribute
     * @return ItemAttributeInterface
     * @throws InvalidArgumentException If invalid.
     */
    protected function createStoredAttribute(array $attribute): ItemAttributeInterface
    {
        $data = new StrictTypedData($attribute);
        $type = $data->get(key: 'type');
        $key = $data->get(key: 'key');

        if (!is_string($type)) {
            throw new InvalidArgumentException('Item attribute type must be a string');
        }

        if (!is_int($key) && !is_string($key)) {
            throw new InvalidArgumentException('Item attribute key must be an int or a string');
        }

        // throws if the type or key is empty, or the value or the meta not storable:
        return new ItemAttribute(
            type: $type,
            key: $key,
            value: $data->get(key: 'value'),
            // set again by the item cart when resolving, the default if invalid:
            name: $data->string(key: 'name'),
            displayValue: $data->string(key: 'display_value'),
            public: $data->bool(key: 'public'),
            priority: $data->int(key: 'priority'),
            meta: $data->array(key: 'meta'),
        );
    }
}