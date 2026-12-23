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
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Exception\LogicException;
use Tobento\Service\Cart\Item\DroppedItems;
use Tobento\Service\Cart\Item\DroppedItemsInterface;
use Tobento\Service\Cart\Item\ItemCartInterface;
use Tobento\Service\Cart\Item\ItemCartsInterface;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\Items;
use Tobento\Service\Cart\Item\ItemsInterface;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Modifier\ModifiersInterface;
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Payment\PaymentInterface;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Cart\Total\Totals;
use Tobento\Service\Cart\Total\TotalsInterface;
use Tobento\Service\Collection\Arr;
use Tobento\Service\Collection\LenientTypedData;
use Tobento\Service\Collection\TypedDataInterface;
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactoryInterface;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * The shop cart.
 *
 * - Adding and updating an item goes through its item cart, which resolves it (title, price, total).
 *   A stored cart is loaded the same way: each stored item is updated again.
 * - Nothing is thrown for the customer: an item not added, not updated or not removed leaves
 *   a message in messages(), the reason for an item in the cart is in its own messages.
 * - items(), totals(), total(), shipping(), payment() and messages() calculate once, lazily: the items modifiers
 *   (e.g. gift items), then the totals modifiers (shipping, fees, promotions, rounding), each in the order added.
 * - shipping() and payment() are merged from the items, payment is required if the total is above zero.
 * - Every change of the added items returns a new cart which calculates again on next use.
 * - data() holds any stored values the cart does not interpret, e.g. the chosen shipping or a comment.
 * - Only id, expiry, the added items and the data are stored, see toArray().
 */
class Cart implements CartInterface, JsonSerializable
{
    /**
     * @var null|ItemsInterface The items after the item modifiers, null if not calculated yet.
     */
    protected null|ItemsInterface $modifiedItems = null;

    /**
     * @var null|TotalsInterface The totals added by the modifiers, null if not calculated yet.
     */
    protected null|TotalsInterface $totals = null;

    /**
     * @var null|PriceInterface The total, null if not calculated yet.
     */
    protected null|PriceInterface $total = null;

    /**
     * @var null|ShippingInterface The shipping merged from the items, null if not calculated yet.
     */
    protected null|ShippingInterface $shipping = null;

    /**
     * @var null|PaymentInterface The payment merged from the items, null if not calculated yet.
     */
    protected null|PaymentInterface $payment = null;

    /**
     * @var null|ShippingInterface The shipping set by the modifiers, merged with the items' shipping.
     */
    protected null|ShippingInterface $modifiedShipping = null;

    /**
     * @var null|PaymentInterface The payment set by the modifiers, merged with the items' payment.
     */
    protected null|PaymentInterface $modifiedPayment = null;

    /**
     * @var null|MessagesInterface The messages after the modifiers, null if not calculated yet.
     */
    protected null|MessagesInterface $calculatedMessages = null;

    /**
     * @var null|DroppedItemsInterface The items dropped when the cart was loaded, null if none.
     */
    protected null|DroppedItemsInterface $droppedItems = null;

    /**
     * @var string What is running on a working copy: '' nothing, 'modifiers' or 'item' (an item cart).
     */
    protected string $running = '';

    /**
     * Create a new Cart.
     *
     * @param string $id The id, a random string set by the storage.
     * @param ItemCartsInterface $itemCarts Add the items by their item cart key.
     * @param ModifiersInterface $modifiers Gift items, shipping, fees, promotions, rounding: items modifiers first, then totals modifiers.
     * @param PriceCalculatorInterface $priceCalculator For the sums.
     * @param PriceFactoryInterface $priceFactory The customer's price factory (currency, taxes), for zero sums.
     * @param DateTimeImmutable $createdAt When the cart was created.
     * @param null|DateTimeImmutable $updatedAt When the cart was last stored with a change, null for the created date.
     * @param null|int|string $userId
     * @param ItemsInterface $items The added items, already resolved by their item carts.
     * @param TypedDataInterface $data Stored values such as ['shipping' => ['parcel' => 'post'], 'order' => ['comment' => '...']].
     * @param MessagesInterface $messages Messages such as an item removed when loading.
     * @throws InvalidArgumentException If the id is empty or the data not storable.
     */
    public function __construct(
        protected string $id,
        protected ItemCartsInterface $itemCarts,
        protected ModifiersInterface $modifiers,
        protected PriceCalculatorInterface $priceCalculator,
        protected PriceFactoryInterface $priceFactory,
        protected DateTimeImmutable $createdAt = new DateTimeImmutable(),
        protected null|DateTimeImmutable $updatedAt = null,
        protected null|int|string $userId = null,
        protected ItemsInterface $items = new Items(),
        protected TypedDataInterface $data = new LenientTypedData(),
        protected MessagesInterface $messages = new Messages(),
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Cart id must not be empty');
        }

        $this->ensureStorable($data->all(), 'data');
    }

    /**
     * Returns the id, a random string set by the storage.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns when the cart was created.
     *
     * @return DateTimeImmutable
     */
    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Returns when the cart was last stored with a change, the created date if never changed.
     *
     * @return DateTimeImmutable
     */
    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt ?? $this->createdAt;
    }

    /**
     * Returns a new cart with the specified updated date. Set by the storage when storing a change.
     *
     * @param DateTimeImmutable $updatedAt
     * @return static
     */
    public function withUpdatedAt(DateTimeImmutable $updatedAt): static
    {
        $new = clone $this;
        $new->updatedAt = $updatedAt;
        return $new;
    }

    /**
     * Returns the user id, null if none.
     *
     * @return null|int|string
     */
    public function userId(): null|int|string
    {
        return $this->userId;
    }

    /**
     * Returns a new cart with the specified user id, e.g. to find the cart of a user again.
     *
     * @param null|int|string $userId
     * @return static
     */
    public function withUserId(null|int|string $userId): static
    {
        $new = clone $this;
        $new->userId = $userId;
        return $new;
    }

    /**
     * Returns the data with typed getters, e.g. data()->string('order.comment').
     * Strings which exactly represent an int, float or bool are valid as that type, values are never cast.
     *
     * @return TypedDataInterface
     */
    public function data(): TypedDataInterface
    {
        return $this->data;
    }

    /**
     * Returns a new cart with the specified data value, e.g. withData('order.comment', 'Please ring twice').
     * Resets the calculation, as modifiers may depend on it (e.g. the chosen shipping).
     * Read the values with the typed getters of data(), e.g. data()->string('order.comment').
     *
     * @param string $key The key in dot notation such as 'order.comment'.
     * @param null|bool|int|float|string|array<array-key, mixed> $value A storable value: scalar, null or arrays of those.
     * @return static
     * @throws InvalidArgumentException If the key is empty or the value not storable.
     * @throws LogicException If called while modifiers or an item cart are running.
     */
    public function withData(string $key, null|bool|int|float|string|array $value): static
    {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Cart data key must not be empty');
        }

        if ($this->running !== '') {
            throw new LogicException('Cart data cannot be changed while modifiers or an item cart are running');
        }

        $this->ensureStorable($value, $key);

        $new = $this->changed();
        $new->data = $this->data()->new(Arr::set($this->data()->all(), $key, $value));
        return $new;
    }

    /**
     * Returns a new cart without the specified data key, e.g. withoutData('order') removes all below 'order'.
     * Resets the calculation, as modifiers may depend on it.
     *
     * @param string $key The key in dot notation.
     * @return static
     * @throws LogicException If called while modifiers or an item cart are running.
     */
    public function withoutData(string $key): static
    {
        if ($this->running !== '') {
            throw new LogicException('Cart data cannot be changed while modifiers or an item cart are running');
        }

        $new = $this->changed();
        $new->data = $this->data()->new(Arr::delete($this->data()->all(), $key));
        return $new;
    }

    /**
     * Returns the added items as stored, without the changes of the item modifiers.
     * Used by item carts, e.g. to add the quantity to an existing item.
     *
     * @return ItemsInterface
     */
    public function addedItems(): ItemsInterface
    {
        return $this->items;
    }

    /**
     * Returns a new cart with the specified item added, e.g. from the product page.
     * Its item cart decides about an existing item with the same key, e.g. adding the quantity to it.
     * If the item cannot be added, the cart has the reason in its messages.
     *
     * @param ItemInterface $item The item as added, with the quantity added only.
     * @return static
     */
    public function withAddedItem(ItemInterface $item): static
    {
        return $this->withResolvedItem(
            $item,
            fn (ItemCartInterface $itemCart, CartInterface $cart): null|ResolvedItemInterface => $itemCart->add($cart, $item),
        );
    }

    /**
     * Returns a new cart with the specified item set as it is, e.g. the quantity changed on the cart page
     * or loaded from storage. If the item cannot be updated, the cart has the reason in its messages.
     *
     * @param ItemInterface $item
     * @return static
     */
    public function withUpdatedItem(ItemInterface $item): static
    {
        return $this->withResolvedItem(
            $item,
            fn (ItemCartInterface $itemCart, CartInterface $cart): null|ResolvedItemInterface => $itemCart->update($cart, $item),
        );
    }

    /**
     * Returns a new cart without the specified item, if its item cart allows it.
     * If the item cannot be removed, e.g. it is not removable, the cart has the reason in its messages.
     *
     * @param string $key The item key.
     * @return static
     */
    public function withoutItem(string $key): static
    {
        $item = $this->addedItems()->get($key);

        if ($item === null) {
            return $this;
        }

        $itemCart = $this->itemCarts->get($item->cart());

        // the item cart gets the new cart: it may add messages, the original stays unchanged.
        $new = $this->changed();

        if ($itemCart !== null) {
            $new->running = 'item';
            $removable = $itemCart->remove($new, $item);
            $new->running = '';

            if (!$removable) {
                return $new;
            }
        }

        $new->items = $new->addedItems()->without($key);
        return $new;
    }

    /**
     * Returns the items dropped when the cart was loaded, e.g. their product is no longer available,
     * as stored with the reasons: the cart is stored again without them.
     *
     * @return DroppedItemsInterface
     */
    public function droppedItems(): DroppedItemsInterface
    {
        return $this->droppedItems ?? new DroppedItems();
    }

    /**
     * Returns a new cart with the specified stored item resolved again by its item cart, e.g. by the cart factory.
     * If it cannot be resolved anymore, it is dropped: in droppedItems() with the reasons of the item cart,
     * not in the cart messages.
     *
     * @param ItemInterface $item
     * @return static
     */
    public function withLoadedItem(ItemInterface $item): static
    {
        $new = $this->changed();
        $reasons = new Messages();
        $itemCart = $this->itemCarts->get($item->cart());

        if ($itemCart === null) {
            $reasons->add(level: 'error', message: 'An item in your cart is no longer available and was removed.');
        } else {
            // the item cart gets a working copy with its own messages, for the reasons:
            $working = clone $new;
            $working->messages = $reasons;
            $working->running = 'item';
            $resolved = $itemCart->update($working, $item);

            if ($resolved !== null) {
                // e.g. a notice of an item which stays:
                $new->items = $new->items->withItem($resolved);
                $new->messages->push($reasons);
                return $new;
            }
        }

        $new->droppedItems = $new->droppedItems()->withItem($item, $reasons);
        return $new;
    }

    /**
     * Returns the items to show: the added items after the item modifiers (e.g. with a gift item).
     *
     * @return ItemsInterface
     */
    public function items(): ItemsInterface
    {
        if ($this->running === '') {
            return $this->calculated()->modifiedItems ?? $this->items;
        }

        return $this->modifiedItems ?? $this->items;
    }

    /**
     * Returns the totals added by the modifiers, such as shipping, fees, promotions and rounding.
     *
     * @return TotalsInterface
     */
    public function totals(): TotalsInterface
    {
        if ($this->running === '') {
            return $this->calculated()->totals ?? new Totals();
        }

        return $this->totals ?? new Totals();
    }

    /**
     * Returns the sum of the item totals, e.g. 'Items CHF 75.00'.
     *
     * @return PriceInterface
     */
    public function itemsTotal(): PriceInterface
    {
        return $this->sum($this->items()->totals());
    }

    /**
     * Returns the total: the item totals plus the totals.
     * While the modifiers run (e.g. the rounding), the total so far.
     *
     * @return PriceInterface
     */
    public function total(): PriceInterface
    {
        if ($this->running !== '') {
            return $this->sum($this->items()->totals(), $this->totals()->totals());
        }

        return $this->calculated()->total ?? $this->zeroPrice();
    }

    /**
     * Returns the shipping the cart allows, e.g. for the checkout:
     * merged from the items and the shipping set by modifiers.
     * While the modifiers run, merged from the items so far.
     *
     * @return ShippingInterface
     */
    public function shipping(): ShippingInterface
    {
        if ($this->running !== '') {
            return $this->mergeShipping($this->items(), $this->modifiedShipping);
        }

        return $this->calculated()->shipping ?? $this->mergeShipping($this->items, null);
    }

    /**
     * Returns the payment the cart allows, merged from all items, required if the total is above zero.
     * While the modifiers run, merged from the items and the total so far.
     *
     * @return PaymentInterface
     */
    public function payment(): PaymentInterface
    {
        if ($this->running !== '') {
            return $this->mergePayment($this->items(), $this->total(), $this->modifiedPayment);
        }

        $cart = $this->calculated();

        return $cart->payment ?? $this->mergePayment($cart->items(), $cart->total(), null);
    }

    /**
     * Returns true if the cart can be ordered: it has items and all of them are orderable.
     *
     * @return bool
     */
    public function orderable(): bool
    {
        return $this->items()->orderable();
    }

    /**
     * Returns the cart messages, e.g. an item removed when loading or a voucher code not valid.
     *
     * @return MessagesInterface
     */
    public function messages(): MessagesInterface
    {
        if ($this->running !== '') {
            return $this->messages;
        }

        return $this->calculated()->calculatedMessages ?? $this->messages;
    }

    /**
     * Returns a new cart with the specified message added, e.g. by the cart factory or a controller.
     *
     * @param string $level The level such as 'error', 'notice' or 'success'.
     * @param string $message The message such as ':title cannot be removed from your cart.'
     * @param array<string, mixed> $parameters The message parameters.
     * @return static
     */
    public function withMessage(string $level, string $message, array $parameters = []): static
    {
        $new = $this->running === '' ? $this->changed() : clone $this;
        $new->messages->add(level: $level, message: $message, parameters: $parameters);
        return $new;
    }

    /**
     * Returns a new cart with the specified messages.
     *
     * @param MessagesInterface $messages
     * @return static
     */
    public function withMessages(MessagesInterface $messages): static
    {
        $new = $this->running === '' ? $this->changed() : clone $this;
        $new->messages = $messages;
        return $new;
    }

    /**
     * Returns a new cart with the specified items to show. For modifiers only.
     *
     * @param ItemsInterface $items
     * @return static
     * @throws LogicException If not called by a modifier.
     */
    public function withItems(ItemsInterface $items): static
    {
        if ($this->running !== 'modifiers') {
            throw new LogicException('withItems() is for modifiers only, use withAddedItem(), withUpdatedItem() or withoutItem()');
        }

        $new = clone $this;
        $new->modifiedItems = $items;
        return $new;
    }

    /**
     * Returns a new cart with the specified totals. For modifiers only.
     *
     * @param TotalsInterface $totals
     * @return static
     * @throws LogicException If not called by a modifier.
     */
    public function withTotals(TotalsInterface $totals): static
    {
        if ($this->running !== 'modifiers') {
            throw new LogicException('withTotals() is for modifiers only');
        }

        $new = clone $this;
        $new->totals = $totals;
        return $new;
    }

    /**
     * Returns a new cart with the specified shipping, replacing the shipping merged from the items,
     * e.g. methods grouped by items or a method removed depending on the total. For modifiers only.
     * Not merged with the items' shipping again, as it would intersect grouped methods.
     * Start from $cart->shipping() to keep what the items and the modifiers before allow.
     *
     * @param ShippingInterface $shipping
     * @return static
     * @throws LogicException If not called by a modifier.
     */
    public function withShipping(ShippingInterface $shipping): static
    {
        if ($this->running !== 'modifiers') {
            throw new LogicException('withShipping() is for modifiers only');
        }

        $new = clone $this;
        $new->modifiedShipping = $shipping;
        return $new;
    }

    /**
     * Returns a new cart with the specified payment, merged with the items' payment. For modifiers only,
     * e.g. a totals modifier removing 'invoice' above a total. Required still follows the total.
     *
     * @param PaymentInterface $payment
     * @return static
     * @throws LogicException If not called by a modifier.
     */
    public function withPayment(PaymentInterface $payment): static
    {
        if ($this->running !== 'modifiers') {
            throw new LogicException('withPayment() is for modifiers only');
        }

        $new = clone $this;
        $new->modifiedPayment = $payment;
        return $new;
    }

    /**
     * Returns the stored data: id, dates, the added items and the data, never the calculated values.
     *
     * @return array{id: string, user_id: null|int|string, created_at: string, updated_at: string, items: array<int, array<string, mixed>>, data: array<array-key, mixed>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'user_id' => $this->userId(),
            'created_at' => $this->createdAt()->format(DateTimeImmutable::ATOM),
            'updated_at' => $this->updatedAt()->format(DateTimeImmutable::ATOM),
            'items' => $this->addedItems()->toArray(),
            'data' => $this->data()->all(),
        ];
    }

    /**
     * Returns the stored data, see toArray().
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns this cart, calculated once: the items modifiers, then the totals modifiers, then the total.
     *
     * @return static
     */
    protected function calculated(): static
    {
        if ($this->totals !== null) {
            return $this;
        }

        $working = clone $this;
        $working->running = 'modifiers';
        $working->modifiedItems = $this->items;
        $working->totals = new Totals();

        $result = $this->modifiers->modify($working);

        if (!$result instanceof self) {
            throw new LogicException(sprintf('Modifiers must return the cart they get, %s returned', $result::class));
        }

        $this->modifiedItems = $result->modifiedItems ?? $this->items;
        $this->totals = $result->totals ?? new Totals();
        $this->calculatedMessages = $result->messages;
        $this->total = $this->sum($this->modifiedItems->totals(), $this->totals->totals());
        $this->shipping = $this->mergeShipping($this->modifiedItems, $result->modifiedShipping);
        $this->payment = $this->mergePayment($this->modifiedItems, $this->total, $result->modifiedPayment);

        return $this;
    }

    /**
     * Returns the shipping set by the modifiers as it is, otherwise the shipping merged from the
     * specified items: not required if no item requires shipping, weight and dimensions zero.
     *
     * @param ItemsInterface $items
     * @param null|ShippingInterface $modified The shipping set by the modifiers.
     * @return ShippingInterface
     */
    protected function mergeShipping(ItemsInterface $items, null|ShippingInterface $modified): ShippingInterface
    {
        if ($modified !== null) {
            return $modified;
        }

        $shipping = new Shipping(required: false);

        foreach ($items as $item) {
            $shipping = $shipping->merge($item->shipping());
        }

        return $shipping;
    }

    /**
     * Returns the payment merged from the specified items and the payment set by the modifiers,
     * required if the total is above zero.
     *
     * @param ItemsInterface $items
     * @param PriceInterface $total
     * @param null|PaymentInterface $modified The payment set by the modifiers.
     * @return PaymentInterface
     */
    protected function mergePayment(ItemsInterface $items, PriceInterface $total, null|PaymentInterface $modified): PaymentInterface
    {
        $payment = new Payment();

        foreach ($items as $item) {
            $payment = $payment->merge($item->payment());
        }

        if ($modified !== null) {
            $payment = $payment->merge($modified);
        }

        return $payment->withRequired($total->gross()->isPositive());
    }

    /**
     * Returns a new cart with the item resolved by its item cart, or with the reason in the messages.
     *
     * @param ItemInterface $item
     * @param callable(ItemCartInterface, CartInterface): (null|ResolvedItemInterface) $resolve Calls add() or update() of the item cart.
     * @return static
     */
    protected function withResolvedItem(ItemInterface $item, callable $resolve): static
    {
        $itemCart = $this->itemCarts->get($item->cart());

        if ($itemCart === null) {
            $new = $this->changed();
            // the id and item cart key for logging, not shown to the customer:
            $new->messages->add(
                level: 'error',
                message: 'The item could not be found.',
                context: ['id' => $item->id(), 'cart' => $item->cart()],
            );
            return $new;
        }

        // the item cart gets the new cart: it may add messages, the original stays unchanged.
        $new = $this->changed();
        $new->running = 'item';
        $resolved = $resolve($itemCart, $new);
        $new->running = '';

        if ($resolved !== null) {
            $new->items = $new->items->withItem($resolved);
        }

        return $new;
    }

    /**
     * Returns a copy with the calculation reset, for the methods changing the added items.
     *
     * @return static
     */
    protected function changed(): static
    {
        $new = clone $this;
        $new->modifiedItems = null;
        $new->totals = null;
        $new->total = null;
        $new->shipping = null;
        $new->payment = null;
        $new->modifiedShipping = null;
        $new->modifiedPayment = null;
        $new->calculatedMessages = null;
        return $new;
    }

    /**
     * Ensures the value can be stored: scalar, null or arrays of those.
     *
     * @param mixed $value
     * @param string|int $key For the exception message.
     * @return void
     * @throws InvalidArgumentException If the value is not storable.
     */
    protected function ensureStorable(mixed $value, string|int $key): void
    {
        if (is_array($value)) {
            foreach ($value as $subKey => $subValue) {
                $this->ensureStorable($subValue, $key.'.'.$subKey);
            }

            return;
        }

        if (!is_scalar($value) && $value !== null) {
            throw new InvalidArgumentException(sprintf('Cart data [%s] must be a scalar, null or an array of those', $key));
        }
    }

    /**
     * Returns the sum of the line prices, a zero price if none.
     *
     * @param LinePricesInterface ...$linePrices
     * @return PriceInterface
     */
    protected function sum(LinePricesInterface ...$linePrices): PriceInterface
    {
        $linePrices = array_filter($linePrices, fn (LinePricesInterface $prices): bool => $prices->count() > 0);

        if (empty($linePrices)) {
            return $this->zeroPrice();
        }

        return $this->priceCalculator->sum(...array_values($linePrices));
    }

    /**
     * Returns a zero price from the customer's price factory (currency, gross or net).
     *
     * @return PriceInterface
     */
    protected function zeroPrice(): PriceInterface
    {
        return $this->priceFactory->createPrice(gross: '0');
    }

    /**
     * Clones the messages as they are mutable.
     */
    public function __clone()
    {
        $this->messages = clone $this->messages;

        if ($this->calculatedMessages !== null) {
            $this->calculatedMessages = clone $this->calculatedMessages;
        }
    }
}