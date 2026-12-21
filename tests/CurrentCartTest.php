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

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\TokenNotFoundException;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Token\CartTokenInterface;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Clock\FrozenClock;

class CurrentCartTest extends TestCase
{
    protected FrozenClock $clock;

    protected InMemoryStorage $storage;

    protected InMemoryTokenStorage $tokenStorage;

    /**
     * @var object{available: bool} Whether the products are available, e.g. set to false to drop the items when loading.
     */
    protected object $products;

    protected function setUp(): void
    {
        $this->clock = new FrozenClock();
        $this->products = new class() {
            public bool $available = true;
        };

        $products = $this->products;
        $itemCart = new class($products) extends AbstractItemCart {
            public function __construct(protected object $products) {}

            protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
            {
                if (!$this->products->available) {
                    $cart->messages()->add(level: 'notice', message: 'The product is not available.');
                    return null;
                }

                $price = Factory::createPriceFactory()->createPrice(gross: '4.50');

                return ResolvedItem::fromItem(item: $item, title: 'Pen', price: $price, total: $price);
            }
        };

        $cartFactory = Factory::createCartFactory(itemCarts: new ItemCarts()->add(key: 'product', itemCart: $itemCart), modifiers: new Modifiers());

        $this->storage = new InMemoryStorage(cartFactory: $cartFactory, lifetime: 3600, clock: $this->clock);
        $this->tokenStorage = new InMemoryTokenStorage(clock: $this->clock);
    }

    protected function createCurrentCart(null|int $tokenLifetime = null): CurrentCart
    {
        return new CurrentCart(
            storage: $this->storage,
            tokenStorage: $this->tokenStorage,
            tokenLifetime: $tokenLifetime,
            clock: $this->clock,
        );
    }

    /**
     * Stores a cart with a pen as in a previous request and returns its token.
     */
    protected function storeCart(null|int $tokenLifetime = null): CartTokenInterface
    {
        $currentCart = $this->createCurrentCart(tokenLifetime: $tokenLifetime);
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));

        $token = $currentCart->persist()->tokenToCommit();
        $this->assertNotNull($token);

        return $token;
    }

    /**
     * Returns true if the cart is stored, otherwise false.
     */
    protected function isStored(string $cartId): bool
    {
        try {
            $this->storage->fetchCart(id: $cartId);
            return true;
        } catch (CartNotFoundException $e) {
            return false;
        }
    }

    /**
     * Returns true if the token is stored, otherwise false.
     */
    protected function isTokenStored(CartTokenInterface $token): bool
    {
        try {
            $this->tokenStorage->fetchToken(id: $token->id());
            return true;
        } catch (TokenNotFoundException $e) {
            return false;
        }
    }

    public function testThatImplementsCurrentCartInterface()
    {
        $this->assertInstanceOf(CurrentCartInterface::class, $this->createCurrentCart());
    }

    public function testStartMethodWithTokenLoadsStoredCart()
    {
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertSame($token->cartId(), $currentCart->cart()->id());
        $this->assertSame(1, $currentCart->cart()->items()->get(key: 'product-1')?->quantity());
        $this->assertSame($token->id(), $currentCart->token()?->id());
    }

    public function testStartMethodWithoutToken()
    {
        $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);

        $this->assertSame(0, $currentCart->cart()->items()->count());
        $this->assertNull($currentCart->token());
    }

    public function testStartMethodStartsWithoutCartOfPreviousRequest()
    {
        // e.g. the same instance on a long-running server:
        $token = $this->storeCart();
        $currentCart = $this->createCurrentCart();

        $currentCart->start(tokenId: $token->id());
        $this->assertSame($token->cartId(), $currentCart->cart()->id());
        $currentCart->persist();

        // a visitor without a token:
        $currentCart->start(tokenId: null);
        $this->assertNotSame($token->cartId(), $currentCart->cart()->id());
        $this->assertNull($currentCart->token());
        $this->assertNull($currentCart->persist()->tokenToCommit());

        // a visitor with an unknown token:
        $currentCart->start(tokenId: 'unknown');
        $this->assertNotSame($token->cartId(), $currentCart->cart()->id());
        $this->assertSame('unknown', $currentCart->persist()->tokenToRemove()?->id());
    }

    public function testStartMethodStartsWithoutSavedCartOfPreviousRequest()
    {
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));

        // not persisted, e.g. an error in the previous request:
        $currentCart->start(tokenId: null);

        $this->assertSame(0, $currentCart->cart()->items()->count());
        $this->assertNull($currentCart->persist()->tokenToCommit());
    }

    public function testCartMethodReturnsNewCartIfNone()
    {
        $currentCart = $this->createCurrentCart();
        $cart = $currentCart->cart();

        $this->assertSame(0, $cart->items()->count());
        // the same cart on each call:
        $this->assertSame($cart, $currentCart->cart());
    }

    public function testCartMethodWithUnknownToken()
    {
        // e.g. a deleted token, removed from the visitor:
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: 'unknown');

        $this->assertSame(0, $currentCart->cart()->items()->count());
        $this->assertNull($currentCart->token());

        $result = $currentCart->persist();
        $this->assertNull($result->tokenToCommit());
        $this->assertSame('unknown', $result->tokenToRemove()?->id());
    }

    public function testCartMethodWithExpiredToken()
    {
        $token = $this->storeCart(tokenLifetime: 60);
        $this->clock = $this->clock->modify('+61 seconds');
        $this->tokenStorage = $this->tokenStorage->withClock(clock: $this->clock);

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertNotSame($token->cartId(), $currentCart->cart()->id());
        $this->assertSame($token->id(), $currentCart->persist()->tokenToRemove()?->id());
        // deleted by the token storage:
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testCartMethodWithCartNotFound()
    {
        // e.g. deleted by the console command cart:purge:
        $token = $this->storeCart();
        $this->storage->deleteCart(cart: $this->storage->fetchCart(id: $token->cartId()));

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertNotSame($token->cartId(), $currentCart->cart()->id());
        $this->assertSame($token->id(), $currentCart->persist()->tokenToRemove()?->id());
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testCartMethodWithExpiredCart()
    {
        $token = $this->storeCart();
        $this->clock = $this->clock->modify('+3601 seconds');
        $this->storage = $this->storage->withClock(clock: $this->clock);

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertNotSame($token->cartId(), $currentCart->cart()->id());
        $this->assertSame($token->id(), $currentCart->persist()->tokenToRemove()?->id());
        $this->assertFalse($this->isStored(cartId: $token->cartId()));
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testCartMethodWithDroppedItemsStoresCartAgain()
    {
        // e.g. the product is no longer available: stored again without it:
        $token = $this->storeCart();
        $this->products->available = false;

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertSame(0, $currentCart->cart()->items()->count());
        $this->assertSame(1, $currentCart->cart()->droppedItems()->count());

        $result = $currentCart->persist();
        $this->assertSame($token->id(), $result->tokenToCommit()?->id());

        $this->products->available = true;
        $this->assertSame(0, $this->storage->fetchCart(id: $token->cartId())->items()->count());
    }

    public function testCartMethodWithoutDroppedItemsDoesNotStoreCartAgain()
    {
        // near miss, nothing changed: the updated date stays:
        $token = $this->storeCart();
        $updatedAt = $this->storage->fetchCart(id: $token->cartId())->updatedAt();
        $this->clock = $this->clock->modify('+10 seconds');
        $this->storage = $this->storage->withClock(clock: $this->clock);

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->cart();
        $currentCart->persist();

        $this->assertEquals($updatedAt, $this->storage->fetchCart(id: $token->cartId())->updatedAt());
    }

    public function testSaveMethodStoresNewCartWithNewToken()
    {
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $cart = $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product'));

        $this->assertSame($currentCart, $currentCart->save(cart: $cart));
        // stored after the response only:
        $this->assertFalse($this->isStored(cartId: $cart->id()));

        $result = $currentCart->persist();
        $token = $result->tokenToCommit();

        $this->assertNull($result->tokenToRemove());
        $this->assertSame($cart->id(), $token?->cartId());
        $this->assertTrue($this->isStored(cartId: $cart->id()));
        $this->assertSame($token, $currentCart->token());
        $this->assertSame($cart->id(), $currentCart->cart()->id());
    }

    public function testSaveMethodKeepsTokenOfStoredCart()
    {
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->save(cart: $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));

        $result = $currentCart->persist();

        $this->assertSame($token->id(), $result->tokenToCommit()?->id());
        $this->assertSame(2, $this->storage->fetchCart(id: $token->cartId())->items()->get(key: 'product-1')?->quantity());
    }

    public function testSaveMethodWithAnotherCart()
    {
        // e.g. the stored cart of a user after the login: a new token, the old one deleted:
        $token = $this->storeCart();
        $userToken = $this->storeCart();
        $userCart = $this->storage->fetchCart(id: $userToken->cartId());

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->save(cart: $userCart);

        $newToken = $currentCart->persist()->tokenToCommit();

        $this->assertSame($userCart->id(), $newToken?->cartId());
        $this->assertNotSame($token->id(), $newToken?->id());
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testSaveMethodSetsUpdatedCart()
    {
        // the stored cart with its updated date:
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));
        $currentCart->persist();

        $this->assertEquals($this->clock->now(), $currentCart->cart()->updatedAt());
    }

    public function testDeleteMethodDeletesCartAndToken()
    {
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());

        $this->assertSame($currentCart, $currentCart->delete());
        $this->assertNull($currentCart->token());
        // deleted after the response only:
        $this->assertTrue($this->isStored(cartId: $token->cartId()));

        $result = $currentCart->persist();

        $this->assertNull($result->tokenToCommit());
        $this->assertSame($token->id(), $result->tokenToRemove()?->id());
        $this->assertFalse($this->isStored(cartId: $token->cartId()));
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testDeleteMethodThenCartMethodReturnsNewCart()
    {
        // e.g. after the order, the layout shows the cart:
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->delete();
        $cart = $currentCart->cart();

        $this->assertNotSame($token->cartId(), $cart->id());
        $this->assertSame(0, $cart->items()->count());

        $result = $currentCart->persist();

        // the new cart is not saved, so not stored and without a token:
        $this->assertNull($result->tokenToCommit());
        $this->assertSame($token->id(), $result->tokenToRemove()?->id());
        $this->assertFalse($this->isStored(cartId: $token->cartId()));
        $this->assertFalse($this->isStored(cartId: $cart->id()));
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testDeleteMethodThenSaveMethodStoresNewCart()
    {
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->delete();
        $cart = $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product'));
        $currentCart->save(cart: $cart);

        $result = $currentCart->persist();

        $this->assertSame($cart->id(), $result->tokenToCommit()?->cartId());
        $this->assertTrue($this->isStored(cartId: $cart->id()));
        $this->assertFalse($this->isStored(cartId: $token->cartId()));
        $this->assertFalse($this->isTokenStored(token: $token));
    }

    public function testDeleteMethodWithNewCart()
    {
        // nothing stored, nothing to delete:
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart()->withAddedItem(new Item(id: '1', cart: 'product')));
        $currentCart->delete();

        $result = $currentCart->persist();

        $this->assertNull($result->tokenToCommit());
        $this->assertNull($result->tokenToRemove());
        $this->assertSame(0, $currentCart->cart()->items()->count());
    }

    public function testTokenMethod()
    {
        $token = $this->storeCart();
        $currentCart = $this->createCurrentCart();

        $this->assertNull($currentCart->token());

        $currentCart->start(tokenId: $token->id());
        $this->assertSame($token->id(), $currentCart->token()?->id());
    }

    public function testPersistMethodIfNotUsed()
    {
        // e.g. a page without the cart: the token is not even loaded:
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $result = $currentCart->persist();

        $this->assertNull($result->tokenToCommit());
        $this->assertNull($result->tokenToRemove());
    }

    public function testPersistMethodIfOnlyRead()
    {
        // the token is committed again, e.g. to renew the cookie:
        $token = $this->storeCart();

        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: $token->id());
        $currentCart->cart();

        $this->assertSame($token->id(), $currentCart->persist()->tokenToCommit()?->id());
    }

    public function testPersistMethodIfNewCartNotSaved()
    {
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $cart = $currentCart->cart();
        $result = $currentCart->persist();

        $this->assertNull($result->tokenToCommit());
        $this->assertNull($result->tokenToRemove());
        $this->assertFalse($this->isStored(cartId: $cart->id()));
    }

    public function testPersistMethodWithTokenLifetime()
    {
        $currentCart = $this->createCurrentCart(tokenLifetime: 3600);
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart());

        $token = $currentCart->persist()->tokenToCommit();

        $this->assertEquals($this->clock->now()->modify('+3600 seconds'), $token?->expiresAt());
    }

    public function testPersistMethodWithoutTokenLifetime()
    {
        $currentCart = $this->createCurrentCart();
        $currentCart->start(tokenId: null);
        $currentCart->save(cart: $currentCart->cart());

        $this->assertNull($currentCart->persist()->tokenToCommit()?->expiresAt());
    }
}