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
use JsonSerializable;
use Tobento\Service\Cart\Item\DroppedItemsInterface;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ItemsInterface;
use Tobento\Service\Cart\Payment\PaymentInterface;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Cart\Total\TotalsInterface;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Message\MessagesInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * The cart: what the customer chose (stored) and what is calculated from it.
 */
interface CartInterface extends JsonSerializable
{
    /**
     * Returns the id, a random string set by the storage.
     *
     * @return string
     */
    public function id(): string;

    /**
     * Returns when the cart was created.
     *
     * @return DateTimeImmutable
     */
    public function createdAt(): DateTimeImmutable;

    /**
     * Returns when the cart was last stored with a change, the created date if never changed.
     *
     * @return DateTimeImmutable
     */
    public function updatedAt(): DateTimeImmutable;

    /**
     * Returns a new cart with the specified updated date. Set by the storage when storing a change.
     *
     * @param DateTimeImmutable $updatedAt
     * @return static
     */
    public function withUpdatedAt(DateTimeImmutable $updatedAt): static;

    /**
     * Returns the user id, null if none.
     *
     * @return null|int|string
     */
    public function userId(): null|int|string;

    /**
     * Returns a new cart with the specified user id, e.g. to find the cart of a user again.
     *
     * @param null|int|string $userId
     * @return static
     */
    public function withUserId(null|int|string $userId): static;

    /**
     * Returns the data with typed getters, e.g. data()->string('order.comment').
     * Strings which exactly represent an int, float or bool are valid as that type, values are never cast.
     *
     * @return TypedDataInterface
     */
    public function data(): TypedDataInterface;

    /**
     * Returns a new cart with the specified data value, e.g. withData('order.comment', 'Please ring twice').
     *
     * @param string $key The key in dot notation such as 'order.comment'.
     * @param null|bool|int|float|string|array<array-key, mixed> $value A storable value: scalar, null or arrays of those.
     * @return static
     */
    public function withData(string $key, null|bool|int|float|string|array $value): static;

    /**
     * Returns a new cart without the specified data key.
     *
     * @param string $key The key in dot notation.
     * @return static
     */
    public function withoutData(string $key): static;

    /**
     * Returns the added items as stored, without the changes of the modifiers.
     *
     * @return ItemsInterface
     */
    public function addedItems(): ItemsInterface;

    /**
     * Returns a new cart with the specified item added, e.g. from the product page:
     * the quantity is added to an existing item with the same key.
     * If the item cannot be added, the cart has the reason in its messages.
     *
     * @param ItemInterface $item
     * @return static
     */
    public function withAddedItem(ItemInterface $item): static;

    /**
     * Returns a new cart with the specified item set as it is, e.g. the quantity changed on the cart page.
     * If the item cannot be updated, the cart has the reason in its messages.
     *
     * @param ItemInterface $item
     * @return static
     */
    public function withUpdatedItem(ItemInterface $item): static;

    /**
     * Returns a new cart without the specified item.
     * If the item is not removable, the cart has the reason in its messages.
     *
     * @param string $key The item key.
     * @return static
     */
    public function withoutItem(string $key): static;

    /**
     * Returns the items dropped when the cart was loaded, e.g. their product is no longer available,
     * as stored with the reasons: the cart is stored again without them.
     *
     * @return DroppedItemsInterface
     */
    public function droppedItems(): DroppedItemsInterface;

    /**
     * Returns the items to show: the added items after the modifiers (e.g. with a gift item).
     *
     * @return ItemsInterface
     */
    public function items(): ItemsInterface;

    /**
     * Returns the totals such as shipping, fees, promotions and rounding.
     *
     * @return TotalsInterface
     */
    public function totals(): TotalsInterface;

    /**
     * Returns the sum of the item totals.
     *
     * @return PriceInterface
     */
    public function itemsTotal(): PriceInterface;

    /**
     * Returns the total: the item totals plus the totals.
     *
     * @return PriceInterface
     */
    public function total(): PriceInterface;

    /**
     * Returns the shipping the cart allows, e.g. for the checkout:
     * merged from the items and the shipping set by modifiers.
     *
     * @return ShippingInterface
     */
    public function shipping(): ShippingInterface;

    /**
     * Returns the payment the cart allows, required if there is something to pay.
     *
     * @return PaymentInterface
     */
    public function payment(): PaymentInterface;

    /**
     * Returns true if the cart can be ordered, otherwise false.
     *
     * @return bool
     */
    public function orderable(): bool;

    /**
     * Returns the cart messages, e.g. an item not added or a voucher code not valid.
     *
     * @return MessagesInterface
     */
    public function messages(): MessagesInterface;

    /**
     * Returns a new cart with the specified message added.
     *
     * @param string $level The level such as 'error', 'notice' or 'success'.
     * @param string $message The message such as ':title cannot be removed from your cart.'
     * @param array<string, mixed> $parameters The message parameters.
     * @return static
     */
    public function withMessage(string $level, string $message, array $parameters = []): static;

    /**
     * Returns a new cart with the specified messages.
     *
     * @param MessagesInterface $messages
     * @return static
     */
    public function withMessages(MessagesInterface $messages): static;

    /**
     * Returns a new cart with the specified items to show. For modifiers only.
     *
     * @param ItemsInterface $items
     * @return static
     */
    public function withItems(ItemsInterface $items): static;

    /**
     * Returns a new cart with the specified totals. For modifiers only.
     *
     * @param TotalsInterface $totals
     * @return static
     */
    public function withTotals(TotalsInterface $totals): static;

    /**
     * Returns a new cart with the specified shipping. For modifiers only.
     *
     * @param ShippingInterface $shipping
     * @return static
     */
    public function withShipping(ShippingInterface $shipping): static;

    /**
     * Returns a new cart with the specified payment. For modifiers only.
     *
     * @param PaymentInterface $payment
     * @return static
     */
    public function withPayment(PaymentInterface $payment): static;

    /**
     * Returns the stored data: what the customer chose, never the calculated values.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}