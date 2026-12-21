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

namespace Tobento\Service\Cart\Test;

use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemCartsInterface;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Modifier\ModifiersInterface;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Test\Mock\ProductItemCart;
use Tobento\Service\Cart\Token\HeaderTransport;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Cart\Token\TokenTransportInterface;
use Tobento\Service\Clock\FrozenClock;
use Tobento\Service\Container\Container;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;

class Factory
{
    /**
     * Returns a price factory with the default currency CHF.
     *
     * @return PriceFactoryInterface
     */
    public static function createPriceFactory(): PriceFactoryInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF');
    }

    /**
     * Returns the item carts with the product item cart by the key 'product'.
     *
     * @return ItemCartsInterface
     */
    public static function createItemCarts(): ItemCartsInterface
    {
        return new ItemCarts()->add(key: 'product', itemCart: new ProductItemCart(priceFactory: static::createPriceFactory()));
    }

    /**
     * Returns a cart factory, by default with the product item cart and without modifiers.
     *
     * @param null|ItemCartsInterface $itemCarts
     * @param null|ModifiersInterface $modifiers
     * @return CartFactoryInterface
     */
    public static function createCartFactory(
        null|ItemCartsInterface $itemCarts = null,
        null|ModifiersInterface $modifiers = null,
    ): CartFactoryInterface {
        $itemCarts ??= static::createItemCarts();

        return new CartFactory(
            itemFactory: new ItemFactory(itemCarts: $itemCarts),
            itemCarts: $itemCarts,
            modifiers: $modifiers ?? new Modifiers(),
            priceCalculator: new PriceCalculator(),
            priceFactory: static::createPriceFactory(),
        );
    }

    /**
     * Returns a container with the cart bindings, e.g. for the current cart, middleware and console tests.
     *
     * @param null|ClockInterface $clock Null for a frozen clock, so dates and expiry are deterministic.
     * @return ContainerInterface
     */
    public static function createContainer(null|ClockInterface $clock = null): ContainerInterface
    {
        $container = new Container();
        $container->set(ClockInterface::class, $clock ?? new FrozenClock());
        $container->set(CartFactoryInterface::class, static::createCartFactory());
        $container->set(StorageInterface::class, static fn (CartFactoryInterface $cartFactory, ClockInterface $clock): StorageInterface => new InMemoryStorage(cartFactory: $cartFactory, clock: $clock));
        $container->set(TokenStorageInterface::class, static fn (ClockInterface $clock): TokenStorageInterface => new InMemoryTokenStorage(clock: $clock));
        $container->set(TokenTransportInterface::class, new HeaderTransport());
        $container->set(CurrentCartInterface::class, CurrentCart::class);

        return $container;
    }
}