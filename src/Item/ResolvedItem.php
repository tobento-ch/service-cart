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
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Payment\PaymentInterface;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Stringable;

/**
 * An item resolved by its item cart: checked, with title, price and total.
 */
class ResolvedItem extends Item implements ResolvedItemInterface
{
    /**
     * Create a new ResolvedItem.
     *
     * @param string $id The id of the purchasable such as the product id.
     * @param string $cart The key of the item cart such as 'product'.
     * @param string $title
     * @param PriceInterface $price The price per piece.
     * @param PriceInterface $total The amount the item adds to the cart total.
     * @param int $quantity
     * @param ItemAttributesInterface $attributes The chosen options, the inputs of the customer and any data of the item cart.
     * @param null|string $key Null for the default key built from the id and the attributes.
     * @param null|object $purchasable The purchasable resolved by the item cart, e.g. the product.
     * @param null|Stringable $image The image of the item, not stored.
     * @param bool $orderable
     * @param bool $updatable If the quantity can be changed in the cart.
     * @param bool $removable If the item can be removed from the cart.
     * @param ShippingInterface $shipping The shipping the item allows, default: required, all methods.
     * @param PaymentInterface $payment The payment the item allows, default: all methods.
     * @param MessagesInterface $messages
     * @throws InvalidArgumentException If the id or the cart is empty, or the quantity lower than 1.
     */
    public function __construct(
        string $id,
        string $cart,
        protected string $title,
        protected PriceInterface $price,
        protected PriceInterface $total,
        int $quantity = 1,
        ItemAttributesInterface $attributes = new ItemAttributes(),
        null|string $key = null,
        protected null|object $purchasable = null,
        protected null|Stringable $image = null,
        protected bool $orderable = true,
        protected bool $updatable = true,
        protected bool $removable = true,
        protected ShippingInterface $shipping = new Shipping(),
        protected PaymentInterface $payment = new Payment(),
        protected MessagesInterface $messages = new Messages(),
    ) {
        parent::__construct(
            id: $id,
            cart: $cart,
            quantity: $quantity,
            attributes: $attributes,
            key: $key,
        );
    }

    /**
     * Create a new resolved item from the specified chosen item, e.g. in an item cart.
     *
     * @param ItemInterface $item The item as chosen by the customer.
     * @param string $title
     * @param PriceInterface $price The price per piece.
     * @param PriceInterface $total The amount the item adds to the cart total.
     * @return static
     */
    public static function fromItem(ItemInterface $item, string $title, PriceInterface $price, PriceInterface $total): static
    {
        return new static(
            id: $item->id(),
            cart: $item->cart(),
            title: $title,
            price: $price,
            total: $total,
            quantity: $item->quantity(),
            attributes: $item->attributes(),
            key: $item instanceof Item ? $item->key : null,
        );
    }

    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Returns a new instance with the specified title.
     *
     * @param string $title
     * @return static
     */
    public function withTitle(string $title): static
    {
        $new = clone $this;
        $new->title = $title;
        return $new;
    }

    /**
     * Returns the price per piece, as resolved by the item cart.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface
    {
        return $this->price;
    }

    /**
     * Returns a new instance with the specified price per piece.
     *
     * @param PriceInterface $price
     * @return static
     */
    public function withPrice(PriceInterface $price): static
    {
        $new = clone $this;
        $new->price = $price;
        return $new;
    }

    /**
     * Returns the total of the item: the amount it adds to the cart total.
     *
     * @return PriceInterface
     */
    public function total(): PriceInterface
    {
        return $this->total;
    }

    /**
     * Returns a new instance with the specified total.
     *
     * @param PriceInterface $total
     * @return static
     */
    public function withTotal(PriceInterface $total): static
    {
        $new = clone $this;
        $new->total = $total;
        return $new;
    }

    /**
     * Returns the purchasable resolved by the item cart, e.g. the product, null if none (e.g. a gift item).
     *
     * @return null|object
     */
    public function purchasable(): null|object
    {
        return $this->purchasable;
    }

    /**
     * Returns a new instance with the specified purchasable.
     *
     * @param null|object $purchasable
     * @return static
     */
    public function withPurchasable(null|object $purchasable): static
    {
        $new = clone $this;
        $new->purchasable = $purchasable;
        return $new;
    }

    /**
     * Returns the image of the item, null if none. Not stored.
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
     * Returns true if the item can be ordered, otherwise false (e.g. out of stock).
     *
     * @return bool
     */
    public function orderable(): bool
    {
        return $this->orderable;
    }

    /**
     * Returns a new instance with the specified orderable state.
     *
     * @param bool $orderable
     * @return static
     */
    public function withOrderable(bool $orderable): static
    {
        $new = clone $this;
        $new->orderable = $orderable;
        return $new;
    }

    /**
     * Returns true if the quantity can be changed in the cart, otherwise false (e.g. a licence).
     *
     * @return bool
     */
    public function updatable(): bool
    {
        return $this->updatable;
    }

    /**
     * Returns a new instance with the specified updatable state.
     *
     * @param bool $updatable
     * @return static
     */
    public function withUpdatable(bool $updatable): static
    {
        $new = clone $this;
        $new->updatable = $updatable;
        return $new;
    }

    /**
     * Returns true if the item can be removed from the cart, otherwise false.
     *
     * @return bool
     */
    public function removable(): bool
    {
        return $this->removable;
    }

    /**
     * Returns a new instance with the specified removable state.
     *
     * @param bool $removable
     * @return static
     */
    public function withRemovable(bool $removable): static
    {
        $new = clone $this;
        $new->removable = $removable;
        return $new;
    }

    /**
     * Returns the shipping the item allows, e.g. for showing "only by post".
     *
     * @return ShippingInterface
     */
    public function shipping(): ShippingInterface
    {
        return $this->shipping;
    }

    /**
     * Returns a new instance with the specified shipping.
     *
     * @param ShippingInterface $shipping
     * @return static
     */
    public function withShipping(ShippingInterface $shipping): static
    {
        $new = clone $this;
        $new->shipping = $shipping;
        return $new;
    }

    /**
     * Returns the payment the item allows.
     *
     * @return PaymentInterface
     */
    public function payment(): PaymentInterface
    {
        return $this->payment;
    }

    /**
     * Returns a new instance with the specified payment.
     *
     * @param PaymentInterface $payment
     * @return static
     */
    public function withPayment(PaymentInterface $payment): static
    {
        $new = clone $this;
        $new->payment = $payment;
        return $new;
    }

    /**
     * Returns the messages of the item, e.g. 'only 3 available'.
     *
     * @return MessagesInterface
     */
    public function messages(): MessagesInterface
    {
        return $this->messages;
    }

    /**
     * Returns a new instance with the specified messages.
     *
     * @param MessagesInterface $messages
     * @return static
     */
    public function withMessages(MessagesInterface $messages): static
    {
        $new = clone $this;
        $new->messages = $messages;
        return $new;
    }

    /**
     * Clones the messages as they are mutable.
     */
    public function __clone()
    {
        $this->messages = clone $this->messages;
    }
}