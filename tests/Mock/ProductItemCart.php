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

namespace Tobento\Service\Cart\Test\Mock;

use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactoryInterface;

/**
 * An item cart with fixed products for the tests: '1' Pen 4.50, '2' Ink 2.00.
 */
class ProductItemCart extends AbstractItemCart
{
    /**
     * @var array<string, array{title: string, price: string}>
     */
    protected array $products = [
        '1' => ['title' => 'Pen', 'price' => '4.50'],
        '2' => ['title' => 'Ink', 'price' => '2.00'],
    ];

    /**
     * Create a new ProductItemCart.
     *
     * @param PriceFactoryInterface $priceFactory
     */
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
    ) {}

    /**
     * Returns the resolved item, null if the product does not exist.
     *
     * @param CartInterface $cart
     * @param ItemInterface $item
     * @return null|ResolvedItemInterface
     */
    protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        $product = $this->products[$item->id()] ?? null;

        if ($product === null) {
            $cart->messages()->add(level: 'error', message: 'The product is not available.');
            return null;
        }

        $price = $this->priceFactory->createPrice(gross: $product['price']);

        return ResolvedItem::fromItem(
            item: $item,
            title: $product['title'],
            price: $price,
            total: new PriceCalculator()->multiply(price: $price, quantity: $item->quantity()),
        );
    }
}