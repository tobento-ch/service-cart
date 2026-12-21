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

use Tobento\Service\Cart\Payment\PaymentInterface;
use Tobento\Service\Cart\Shipping\ShippingInterface;
use Tobento\Service\Message\MessagesAware;
use Tobento\Service\Message\MessagesInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Stringable;

/**
 * An item resolved by its item cart: checked, with title, price and total.
 *
 * The cart holds only resolved items. Only what the customer chose is stored, see toArray().
 */
interface ResolvedItemInterface extends ItemInterface, MessagesAware
{
    /**
     * Returns the title.
     *
     * @return string
     */
    public function title(): string;

    /**
     * Returns a new instance with the specified title.
     *
     * @param string $title
     * @return static
     */
    public function withTitle(string $title): static;

    /**
     * Returns the price per piece, as resolved by the item cart.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface;

    /**
     * Returns a new instance with the specified price per piece.
     *
     * @param PriceInterface $price
     * @return static
     */
    public function withPrice(PriceInterface $price): static;

    /**
     * Returns the total of the item: the amount it adds to the cart total.
     *
     * @return PriceInterface
     */
    public function total(): PriceInterface;

    /**
     * Returns a new instance with the specified total.
     *
     * @param PriceInterface $total
     * @return static
     */
    public function withTotal(PriceInterface $total): static;

    /**
     * Returns the purchasable resolved by the item cart, e.g. the product, null if none (e.g. a gift item).
     * Not stored. Other services check it for their interfaces, e.g. a ShippableInterface.
     *
     * @return null|object
     */
    public function purchasable(): null|object;

    /**
     * Returns a new instance with the specified purchasable.
     *
     * @param null|object $purchasable
     * @return static
     */
    public function withPurchasable(null|object $purchasable): static;

    /**
     * Returns the image of the item, null if none. Not stored.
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
     * Returns true if the item can be ordered, otherwise false (e.g. out of stock).
     *
     * @return bool
     */
    public function orderable(): bool;

    /**
     * Returns a new instance with the specified orderable state.
     *
     * @param bool $orderable
     * @return static
     */
    public function withOrderable(bool $orderable): static;

    /**
     * Returns true if the quantity can be changed in the cart, otherwise false (e.g. a licence).
     *
     * @return bool
     */
    public function updatable(): bool;

    /**
     * Returns a new instance with the specified updatable state.
     *
     * @param bool $updatable
     * @return static
     */
    public function withUpdatable(bool $updatable): static;

    /**
     * Returns true if the item can be removed from the cart, otherwise false.
     *
     * @return bool
     */
    public function removable(): bool;

    /**
     * Returns a new instance with the specified removable state.
     *
     * @param bool $removable
     * @return static
     */
    public function withRemovable(bool $removable): static;

    /**
     * Returns the shipping the item allows, e.g. for showing "only by post",
     * with the weight and dimensions of one piece.
     *
     * @return ShippingInterface
     */
    public function shipping(): ShippingInterface;

    /**
     * Returns a new instance with the specified shipping.
     *
     * @param ShippingInterface $shipping
     * @return static
     */
    public function withShipping(ShippingInterface $shipping): static;

    /**
     * Returns the payment the item allows.
     *
     * @return PaymentInterface
     */
    public function payment(): PaymentInterface;

    /**
     * Returns a new instance with the specified payment.
     *
     * @param PaymentInterface $payment
     * @return static
     */
    public function withPayment(PaymentInterface $payment): static;

    /**
     * Returns a new instance with the specified messages.
     *
     * @param MessagesInterface $messages
     * @return static
     */
    public function withMessages(MessagesInterface $messages): static;
}