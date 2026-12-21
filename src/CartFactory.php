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

namespace Tobento\Service\Cart;

use DateTimeImmutable;
use Exception;
use Tobento\Service\Cart\Exception\CartCreateException;
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Item\ItemCartsInterface;
use Tobento\Service\Cart\Item\ItemFactoryInterface;
use Tobento\Service\Cart\Modifier\ModifiersInterface;
use Tobento\Service\Collection\LenientTypedData;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactoryInterface;

/**
 * Creates carts with their services. Created per request after the customer's taxes and price rules are set.
 */
class CartFactory implements CartFactoryInterface
{
    /**
     * Create a new CartFactory.
     *
     * @param ItemFactoryInterface $itemFactory
     * @param ItemCartsInterface $itemCarts
     * @param ModifiersInterface $modifiers
     * @param PriceCalculatorInterface $priceCalculator
     * @param PriceFactoryInterface $priceFactory The customer's price factory (currency, taxes).
     */
    public function __construct(
        protected ItemFactoryInterface $itemFactory,
        protected ItemCartsInterface $itemCarts,
        protected ModifiersInterface $modifiers,
        protected PriceCalculatorInterface $priceCalculator,
        protected PriceFactoryInterface $priceFactory,
    ) {}

    /**
     * Create a new cart without items.
     *
     * @param string $id A random string.
     * @param null|int|string $userId Null if none.
     * @param null|DateTimeImmutable $createdAt Null for now.
     * @param null|DateTimeImmutable $updatedAt Null for the created date.
     * @param array<array-key, mixed> $data Stored values, scalar, null or arrays of those.
     * @return Cart
     * @throws CartCreateException If the id is empty or the data not storable.
     */
    public function createCart(
        string $id,
        null|int|string $userId = null,
        null|DateTimeImmutable $createdAt = null,
        null|DateTimeImmutable $updatedAt = null,
        array $data = [],
    ): Cart {
        try {
            return new Cart(
                id: $id,
                userId: $userId,
                itemCarts: $this->itemCarts,
                modifiers: $this->modifiers,
                priceCalculator: $this->priceCalculator,
                priceFactory: $this->priceFactory,
                createdAt: $createdAt ?? new DateTimeImmutable(),
                updatedAt: $updatedAt,
                data: $this->createData($data),
            );
        } catch (InvalidArgumentException $e) {
            throw new CartCreateException(
                data: ['id' => $id, 'user_id' => $userId, 'data' => $data],
                message: $e->getMessage(),
                previous: $e,
            );
        }
    }

    /**
     * Create a cart from stored data: each stored item is updated again by its item cart.
     * An item which cannot be updated anymore is dropped: in droppedItems() with the reasons,
     * so the cart is stored again without it.
     *
     * @param array<array-key, mixed> $data Such as ['id' => '...', 'user_id' => 5, 'created_at' => '...', 'updated_at' => '...', 'items' => [...], 'data' => [...]]
     * @return Cart
     * @throws CartCreateException If the id, the user id, a date or the data is invalid.
     */
    public function createCartFromArray(array $data): Cart
    {
        try {
            $id = $data['id'] ?? null;

            if (!is_string($id) || trim($id) === '') {
                throw new InvalidArgumentException('Cart id must be a non-empty string');
            }

            $userId = $data['user_id'] ?? null;

            if (!is_null($userId) && !is_int($userId) && !is_string($userId)) {
                throw new InvalidArgumentException('Cart user_id must be null, an int or a string');
            }

            $cartData = $data['data'] ?? [];

            if (!is_array($cartData)) {
                throw new InvalidArgumentException('Cart data must be an array');
            }

            $cart = $this->createCart(
                id: $id,
                userId: $userId,
                createdAt: $this->createDate($data['created_at'] ?? null, 'created_at'),
                updatedAt: $this->createDate($data['updated_at'] ?? null, 'updated_at'),
                data: $cartData,
            );
        } catch (InvalidArgumentException $e) {
            // with the whole stored data, also if createCart() throws:
            throw new CartCreateException(
                data: $data,
                message: $e->getMessage(),
                previous: $e,
            );
        }
        $items = $data['items'] ?? [];

        if (!is_array($items)) {
            $items = [];
        }

        foreach ($items as $itemData) {
            if (!is_array($itemData)) {
                continue;
            }

            $item = $this->itemFactory->createItemFromArray($itemData);

            if ($item === null) {
                $cart = $cart->withMessage('notice', 'An item in your cart is no longer available and was removed.');
                continue;
            }

            $cart = $cart->withLoadedItem($item);
        }

        return $cart;
    }

    /**
     * Returns the typed data of a cart: strings which exactly represent an int, float or bool
     * are valid as that type, e.g. a value from a form.
     *
     * @param array<array-key, mixed> $data
     * @return TypedDataInterface
     */
    protected function createData(array $data): TypedDataInterface
    {
        return new LenientTypedData($data);
    }

    /**
     * Returns the date from stored data, null if not stored.
     *
     * @param mixed $date
     * @param string $name For the exception message.
     * @return null|DateTimeImmutable
     * @throws InvalidArgumentException
     */
    protected function createDate(mixed $date, string $name): null|DateTimeImmutable
    {
        if ($date === null) {
            return null;
        }

        if (!is_string($date)) {
            throw new InvalidArgumentException(sprintf('Cart %s must be null or a date string', $name));
        }

        try {
            return new DateTimeImmutable($date);
        } catch (Exception $e) {
            throw new InvalidArgumentException(sprintf('Cart %s must be a valid date', $name), 0, $e);
        }
    }
}