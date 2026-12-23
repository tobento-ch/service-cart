# Cart Service

A cart of anything purchasable, storing only what the customer chose and calculating the rest with exact prices.

## Table of Contents

- [Getting started](#getting-started)
    - [Requirements](#requirements)
    - [Highlights](#highlights)
- [Documentation](#documentation)
    - [Basic Usage](#basic-usage)
    - [Cart](#cart)
        - [Cart Factory](#cart-factory)
        - [Cart Interface](#cart-interface)
        - [Cart Messages](#cart-messages)
    - [Cart Storage](#cart-storage)
        - [Storage Interface](#storage-interface)
        - [In Memory Storage](#in-memory-storage)
        - [Session Storage](#session-storage)
        - [Cookie Storage](#cookie-storage)
        - [Repository Storage](#repository-storage)
        - [Expired Carts](#expired-carts)
    - [Cart Tokens](#cart-tokens)
        - [Cart Token Interface](#cart-token-interface)
        - [Token Storages](#token-storages)
            - [Token Storage Interface](#token-storage-interface)
            - [In Memory Token Storage](#in-memory-token-storage)
            - [Session Token Storage](#session-token-storage)
            - [Repository Token Storage](#repository-token-storage)
            - [Cart Id Token Storage](#cart-id-token-storage)
            - [Expired Tokens](#expired-tokens)
        - [Token Transports](#token-transports)
            - [Token Transport Interface](#token-transport-interface)
            - [Cookie Transport](#cookie-transport)
            - [Header Transport](#header-transport)
            - [Token Transport Collection](#token-transport-collection)
    - [Current Cart](#current-cart)
        - [Current Cart Interface](#current-cart-interface)
        - [Cart Middleware](#cart-middleware)
    - [Items](#items)
        - [Item Factory](#item-factory)
        - [Item Interface](#item-interface)
        - [Resolved Item Interface](#resolved-item-interface)
        - [Item Collection](#item-collection)
        - [Item Attribute Interface](#item-attribute-interface)
        - [Item Attribute Collection](#item-attribute-collection)
        - [Dropped Items](#dropped-items)
    - [Item Carts](#item-carts)
        - [Item Cart Interface](#item-cart-interface)
        - [Abstract Item Cart](#abstract-item-cart)
        - [Item Cart Collection](#item-cart-collection)
        - [Cart Item Aware](#cart-item-aware)
    - [Modifiers](#modifiers)
        - [Items Modifier Interface](#items-modifier-interface)
        - [Totals Modifier Interface](#totals-modifier-interface)
        - [Modifier Collection](#modifier-collection)
        - [Changing the Calculated Cart](#changing-the-calculated-cart)
        - [Built-in Modifiers](#built-in-modifiers)
    - [Totals](#totals)
        - [Total Interface](#total-interface)
        - [Total Collection](#total-collection)
    - [Methods](#methods)
        - [Methods Interface](#methods-interface)
        - [Grouped Methods](#grouped-methods)
    - [Shipping](#shipping)
        - [Shipping Interface](#shipping-interface)
        - [Weight Factory](#weight-factory)
        - [Weight Interface](#weight-interface)
        - [Dimensions Factory](#dimensions-factory)
        - [Dimensions Interface](#dimensions-interface)
    - [Payment](#payment)
        - [Payment Interface](#payment-interface)
    - [Fingerprint](#fingerprint)
        - [Content Fingerprint](#content-fingerprint)
        - [Fingerprint Collection](#fingerprint-collection)
    - [Console](#console)
        - [Delete Expired Carts Command](#delete-expired-carts-command)
    - [Exceptions](#exceptions)
    - [Learn More](#learn-more)
        - [Setting Up the Cart with a Container](#setting-up-the-cart-with-a-container)
        - [A Cart in a PSR-15 App](#a-cart-in-a-psr-15-app)
        - [Checking the Cart Before Ordering](#checking-the-cart-before-ordering)
    - [Used By](#used-by)
- [Credits](#credits)
___

# Getting started

Add the latest version of the cart service running this command.

```
composer require tobento/service-cart
```

## Requirements

- PHP 8.4 or greater
- ext-bcmath

## Highlights

- Framework-agnostic, will work with any project
- Decoupled design, [immutable carts](#cart)
- Stores only what the customer chose, the prices and titles are [resolved again](#item-carts) on every load
- Items no longer available are [dropped](#dropped-items) with their reason, e.g. a product taken offline
- [Item carts](#item-carts) for each kind of purchasable, e.g. products, gift cards or licences
- [Item attributes](#item-attribute-interface) for chosen options, inputs of the customer and surcharges
- [Modifiers](#modifiers) for the items and the totals, e.g. fees, shipping groups or cash rounding
- Exact prices and taxes with the [money service](https://github.com/tobento-ch/service-money)
- Storages [in memory](#in-memory-storage), [in the session](#session-storage), [in a cookie](#cookie-storage) or [in a database](#repository-storage)
- [Cart tokens](#cart-tokens) keep the cart id secret, sent by [cookie](#cookie-transport) or [header](#header-transport)
- PSR-15 [middleware](#cart-middleware) for the [cart of the current visitor](#current-cart)
- [Fingerprints](#fingerprint) to check that the cart did not change before ordering

# Documentation

## Basic Usage

An [item cart](#item-carts) resolves the items of one kind of purchasable: it checks them and sets their title and price. The cart stores only what the customer chose, e.g. the product id and the quantity, and asks the item cart for the rest:

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;

// Resolves the items of your products: checks them and sets their title and price.
class ProductItemCart extends AbstractItemCart
{
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
    ) {}

    protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        // e.g. read from your product repository:
        $products = ['1' => ['title' => 'Pen', 'price' => '4.50']];

        if (!isset($products[$item->id()])) {
            $cart->messages()->add(level: 'error', message: 'The product was not found.');
            return null;
        }

        $price = $this->priceFactory->createPrice(gross: $products[$item->id()]['price']);

        return ResolvedItem::fromItem(
            item: $item,
            title: $products[$item->id()]['title'],
            price: $price,
            total: new PriceCalculator()->multiply(price: $price, quantity: $item->quantity()),
        );
    }
}

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$itemCarts = new ItemCarts()->add(key: 'product', itemCart: new ProductItemCart(priceFactory: $priceFactory));

$cartFactory = new CartFactory(
    itemFactory: new ItemFactory(itemCarts: $itemCarts),
    itemCarts: $itemCarts,
    modifiers: new Modifiers(),
    priceCalculator: new PriceCalculator(),
    priceFactory: $priceFactory,
);

$cart = $cartFactory->createCart(id: bin2hex(random_bytes(16)));

$cart = $cart->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

foreach ($cart->items() as $item) {
    echo $item->title().': '.$item->quantity().' x '.$item->price()->gross()->value().PHP_EOL;
}
// Pen: 2 x 4.50

var_dump($cart->total()->gross()->value());
// string(4) "9.00"
```

The parts used in the example:

- [Cart Factory](#cart-factory) and [Cart Interface](#cart-interface)
- [Abstract Item Cart](#abstract-item-cart) and [Item Cart Collection](#item-cart-collection)
- [Item Interface](#item-interface), [Resolved Item Interface](#resolved-item-interface) and [Item Factory](#item-factory)
- [Modifier Collection](#modifier-collection)
- [Price Factory](https://github.com/tobento-ch/service-money#price-factory) and [Price Calculator](https://github.com/tobento-ch/service-money#price-calculator) of the money service

## Cart

A cart implements the `CartInterface`. It stores only what the customer chose: the added items with their quantity and [attributes](#item-attribute-interface), and the cart data, e.g. an order comment. Everything else is calculated from it when first needed: the [items](#item-collection) resolved by their [item carts](#item-carts), the [totals](#totals) and the total, the [shipping](#shipping) and the [payment](#payment). Carts are immutable: every change returns a new cart.

### Cart Factory

The `CartFactory` creates carts, implementing the `CartFactoryInterface`. It gives every cart the services it needs: the [item carts](#item-cart-collection), the [modifiers](#modifier-collection), the price calculator and the price factory of the customer, e.g. with its currency and taxes. Create it per request, after the customer's taxes and price rules are set:

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

// with your item carts added, e.g. the ProductItemCart of the Basic Usage:
$itemCarts = new ItemCarts();

$cartFactory = new CartFactory(
    // Creates the items of a stored cart, see Item Factory:
    itemFactory: new ItemFactory(itemCarts: $itemCarts),
    // The item carts resolving the items, see Item Cart Collection:
    itemCarts: $itemCarts,
    // The modifiers of the items and totals, see Modifier Collection:
    modifiers: new Modifiers(),
    // The price calculator of the money service:
    priceCalculator: new PriceCalculator(),
    // The price factory of the customer, e.g. with the currency and taxes, of the money service:
    priceFactory: $priceFactory,
);

var_dump($cartFactory instanceof CartFactoryInterface);
// bool(true)
```

The [cart data](#cart-interface) are created as [`LenientTypedData`](https://github.com/tobento-ch/service-collection#lenient-typed-data). To accept only values which already have the requested type, extend the factory and create them as [`StrictTypedData`](https://github.com/tobento-ch/service-collection#strict-typed-data):

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Collection\StrictTypedData;
use Tobento\Service\Collection\TypedDataInterface;

class StrictCartFactory extends CartFactory
{
    protected function createData(array $data): TypedDataInterface
    {
        return new StrictTypedData(data: $data);
    }
}
```

**createCart**

Creates a new cart without items, implementing the [`CartInterface`](#cart-interface):

```php
use Tobento\Service\Cart\CartInterface;

// the $cartFactory from the Basic Usage

$cart = $cartFactory->createCart(
    // A random string, e.g. created by the storage:
    id: 'a3f9c2',
    // The user id, null if none:
    userId: 5,
    // When the cart was created, null for now:
    createdAt: new DateTimeImmutable('2026-12-01 10:00:00'),
    // When the cart was last changed, null for the created date:
    updatedAt: null,
    // Stored values: scalar, null or arrays of those:
    data: ['order' => ['comment' => 'Please ring twice']],
);

var_dump($cart instanceof CartInterface);
// bool(true)
```

**createCartFromArray**

Creates a cart from stored data, e.g. by a [storage](#cart-storage). Each item is resolved again by its [item cart](#item-cart-interface), so its title and price are current. An item which cannot be resolved anymore is not added. It is in the [dropped items](#dropped-items) with its reason, and the cart is stored again without it:

```php
$cart = $cartFactory->createCartFromArray(data: [
    'id' => 'a3f9c2',
    'user_id' => 5,
    'created_at' => '2026-12-01 10:00:00',
    'updated_at' => '2026-12-02 08:30:00',
    'items' => [
        ['id' => '1', 'cart' => 'product', 'quantity' => 2],
        // a product no longer available:
        ['id' => '9', 'cart' => 'product', 'quantity' => 1],
    ],
    'data' => [],
]);

var_dump($cart instanceof CartInterface);
// bool(true)

var_dump($cart->addedItems()->count());
// int(1)

var_dump($cart->droppedItems()->count());
// int(1)
```

Both methods throw a `CartCreateException` if the id, the user id, a date or the data is invalid. It returns the data the cart was created from, e.g. to log which stored data is invalid:

```php
use Tobento\Service\Cart\Exception\CartCreateException;

try {
    $cart = $cartFactory->createCartFromArray(data: ['id' => 'a3f9c2', 'created_at' => 'invalid']);
} catch (CartCreateException $e) {
    var_dump($e->getMessage());
    // string(36) "Cart created_at must be a valid date"

    var_dump($e->data());
    // array(2) {
    //   ["id"]=>
    //   string(6) "a3f9c2"
    //   ["created_at"]=>
    //   string(7) "invalid"
    // }
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Cart Interface

All examples below use this cart, with the `$cartFactory` from the [Basic Usage](#basic-usage):

```php
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\Item;

$cart = $cartFactory->createCart(id: 'a3f9c2', createdAt: new DateTimeImmutable('2026-12-01 10:00:00'));

$cart = $cart->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 3));

var_dump($cart instanceof CartInterface);
// bool(true)
```

**id**

Returns the id, a random string set by the storage:

```php
var_dump($cart->id());
// string(6) "a3f9c2"
```

**createdAt**, **updatedAt** and **withUpdatedAt**

Return when the cart was created and last changed. The updated date is set by the storage when it stores a change, e.g. to let carts expire:

```php
var_dump($cart->createdAt()->format('Y-m-d H:i'));
// string(16) "2026-12-01 10:00"

$updatedCart = $cart->withUpdatedAt(updatedAt: new DateTimeImmutable('2026-12-02 08:30:00'));

var_dump($updatedCart->updatedAt()->format('Y-m-d H:i'));
// string(16) "2026-12-02 08:30"
```

**userId** and **withUserId**

Return and set the user id, e.g. to find the cart of a user again with the [Repository Storage](#repository-storage). It is an int or a string, null if none:

```php
var_dump($cart->userId());
// NULL

$userCart = $cart->withUserId(userId: 5);

var_dump($userCart->userId());
// int(5)
```

**data**, **withData** and **withoutData**

Change the cart data by a key in dot notation, e.g. an order comment or the chosen shipping method. The values must be storable: scalar, null or arrays of those. `data()` returns them as [typed data](https://github.com/tobento-ch/service-collection#typed-data) of the collection service, so each getter returns its type or the default. Strings which exactly represent an int, float or bool are valid as that type, e.g. a value from a form, and values are never cast:

```php
use Tobento\Service\Collection\TypedDataInterface;

$dataCart = $cart
    ->withData(key: 'order.comment', value: 'Please ring twice')
    ->withData(key: 'order.gift', value: '1');

var_dump($dataCart->data() instanceof TypedDataInterface);
// bool(true)

var_dump($dataCart->data()->string(key: 'order.comment'));
// string(17) "Please ring twice"

var_dump($dataCart->data()->bool(key: 'order.gift'));
// bool(true)

var_dump($dataCart->data()->string(key: 'order.date', default: 'none'));
// string(4) "none"

$dataCart = $dataCart->withoutData(key: 'order.gift');

var_dump($dataCart->data()->all());
// array(1) {
//   ["order"]=>
//   array(1) {
//     ["comment"]=>
//     string(17) "Please ring twice"
//   }
// }

$dataCart = $dataCart->withoutData(key: 'order.comment');

var_dump($dataCart->data()->has(key: 'order.comment'));
// bool(false)
```

`withData()` throws an `InvalidArgumentException` if the value is not storable:

```php
use Tobento\Service\Cart\Exception\InvalidArgumentException;

try {
    $dataCart = $cart->withData(key: 'order.date', value: ['date' => new DateTimeImmutable()]);
} catch (InvalidArgumentException $e) {
    var_dump($e->getMessage());
    // string(71) "Cart data [order.date.date] must be a scalar, null or an array of those"
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

**addedItems** and **withAddedItem**

`withAddedItem()` adds an [item](#item-interface), e.g. from the product page. Its [item cart](#item-cart-interface) decides about an existing item with the same [key](#item-interface), e.g. adding the quantity to it as the [Abstract Item Cart](#abstract-item-cart) does. `addedItems()` returns the [items](#item-collection) as the customer added them, without the changes of the [modifiers](#modifiers):

```php
use Tobento\Service\Cart\Item\ItemsInterface;

// adds the quantity to the item with the same key:
$addedCart = $cart->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 1));

$addedItems = $addedCart->addedItems();

var_dump($addedItems instanceof ItemsInterface);
// bool(true)

var_dump($addedItems->get(key: 'product-1')->quantity());
// int(4)
```

If the item cannot be added, e.g. the product does not exist, the cart is unchanged and has the reason in its [messages](#cart-messages):

```php
$addedCart = $cart->withAddedItem(item: new Item(id: '9', cart: 'product'));

foreach ($addedCart->messages()->all() as $message) {
    var_dump($message->message());
    // string(26) "The product was not found."
}
```

**withUpdatedItem**

Sets an item as it is, e.g. the quantity changed on the cart page. If it cannot be updated, the cart has the reason in its [messages](#cart-messages):

```php
$item = $cart->addedItems()->get(key: 'product-1');

$updatedCart = $cart->withUpdatedItem(item: $item->withQuantity(quantity: 5));

var_dump($updatedCart->addedItems()->get(key: 'product-1')->quantity());
// int(5)
```

**withoutItem**

Removes the item with the specified key, if its [item cart](#item-cart-interface) allows it. If not, e.g. the item is not removable, the cart has the reason in its [messages](#cart-messages):

```php
$emptyCart = $cart->withoutItem(key: 'product-1');

var_dump($emptyCart->addedItems()->count());
// int(0)
```

**droppedItems**

Returns the [dropped items](#dropped-items): the items which could not be resolved when the cart was loaded, with their reasons, e.g. to tell the customer:

```php
use Tobento\Service\Cart\Item\DroppedItemsInterface;

$storedCart = $cartFactory->createCartFromArray(data: [
    'id' => 'a3f9c2',
    'items' => [['id' => '9', 'cart' => 'product', 'quantity' => 1]],
]);

$droppedItems = $storedCart->droppedItems();

var_dump($droppedItems instanceof DroppedItemsInterface);
// bool(true)

foreach ($droppedItems->messages()->all() as $message) {
    var_dump($message->message());
    // string(26) "The product was not found."
}
```

**items**

Returns the [items](#item-collection) to show: the added items after the [modifiers](#modifiers), e.g. with a gift added by a promotion:

```php
$items = $cart->items();

var_dump($items instanceof ItemsInterface);
// bool(true)

foreach ($items as $item) {
    var_dump($item->title());
    // string(3) "Pen"
}
```

**totals**

Returns the [totals](#total-collection) added by the [modifiers](#modifiers), e.g. shipping costs, fees, discounts or a rounding:

```php
use Tobento\Service\Cart\Total\TotalsInterface;

$totals = $cart->totals();

var_dump($totals instanceof TotalsInterface);
// bool(true)

var_dump($totals->count());
// int(0)
```

**itemsTotal**

Returns the sum of the item totals as a price implementing the `PriceInterface` of the [money service](https://github.com/tobento-ch/service-money):

```php
use Tobento\Service\Money\Price\PriceInterface;

$itemsTotal = $cart->itemsTotal();

var_dump($itemsTotal instanceof PriceInterface);
// bool(true)

var_dump($itemsTotal->gross()->value());
// string(5) "13.50"
```

**total**

Returns the total to pay: the item totals plus the totals:

```php
$total = $cart->total();

var_dump($total instanceof PriceInterface);
// bool(true)

var_dump($total->gross()->value());
// string(5) "13.50"
```

**shipping**

Returns the [shipping](#shipping-interface) the cart allows, e.g. for the checkout: merged from the items and changed by the modifiers. It is [required](#shipping-interface) if at least one item requires shipping:

```php
use Tobento\Service\Cart\Shipping\ShippingInterface;

$shipping = $cart->shipping();

var_dump($shipping instanceof ShippingInterface);
// bool(true)

var_dump($shipping->required());
// bool(true)
```

**payment**

Returns the [payment](#payment-interface) the cart allows, e.g. for the checkout. It is [required](#payment-interface) if the total is above zero:

```php
use Tobento\Service\Cart\Payment\PaymentInterface;

$payment = $cart->payment();

var_dump($payment instanceof PaymentInterface);
// bool(true)

var_dump($payment->required());
// bool(true)
```

**orderable**

Returns true if the cart can be ordered: its [items](#item-collection) are [orderable](#item-collection), so it has items and all of them are orderable:

```php
var_dump($cart->orderable());
// bool(true)

var_dump($cart->withoutItem(key: 'product-1')->orderable());
// bool(false)
```

**messages**, **withMessage** and **withMessages**

Return and add the [messages](#cart-messages) of the cart.

**withItems**, **withTotals**, **withShipping** and **withPayment**

Change the calculated [items](#changing-the-calculated-cart), [totals](#changing-the-calculated-cart), [shipping](#changing-the-calculated-cart) and [payment](#changing-the-calculated-cart) of the cart, for [modifiers](#modifiers) only.

**toArray** and **jsonSerialize**

Return the data to store: what the customer chose, never the calculated values. The [storages](#cart-storage) store it and create the cart again with the [Cart Factory](#cart-factory):

```php
var_dump($cart->toArray());
// array(6) {
//   ["id"]=>
//   string(6) "a3f9c2"
//   ["user_id"]=>
//   NULL
//   ["created_at"]=>
//   string(25) "2026-12-01T10:00:00+00:00"
//   ["updated_at"]=>
//   string(25) "2026-12-01T10:00:00+00:00"
//   ["items"]=>
//   array(1) {
//     [0]=>
//     array(4) {
//       ["id"]=>
//       string(1) "1"
//       ["cart"]=>
//       string(7) "product"
//       ["quantity"]=>
//       int(3)
//       ["attributes"]=>
//       array(0) {
//       }
//     }
//   }
//   ["data"]=>
//   array(0) {
//   }
// }

echo json_encode($cart);
// {"id":"a3f9c2","user_id":null,"created_at":"2026-12-01T10:00:00+00:00","updated_at":"2026-12-01T10:00:00+00:00","items":[{"id":"1","cart":"product","quantity":3,"attributes":[]}],"data":[]}
```

### Cart Messages

The messages tell the customer what happened to the cart, e.g. an item not added, a quantity lowered to the stock or a code no longer valid. They are added by the [item carts](#item-carts) and the [modifiers](#modifiers), when the cart is loaded, and by your code with `withMessage()`. They are not stored with the cart, so show them in the same response, or flash them for the next one, e.g. pushed to the [flash messages](https://github.com/tobento-ch/service-responser#flash-messages) of the responser service on a redirect, as in [A Cart in a PSR-15 App](#a-cart-in-a-psr-15-app). The messages implement the `MessagesInterface` of the [message service](https://github.com/tobento-ch/service-message). The parameters are replaced when shown, e.g. after translating the message:

```php
use Tobento\Service\Message\Messages;
use Tobento\Service\Message\MessagesInterface;

// the $cart from the Cart Interface

$messageCart = $cart->withMessage(level: 'success', message: ':title was added to your cart.', parameters: [':title' => 'Pen']);

$messages = $messageCart->messages();

var_dump($messages instanceof MessagesInterface);
// bool(true)

var_dump($messages->first()->message());
// string(30) ":title was added to your cart."

var_dump($messages->first()->parameters());
// array(1) {
//   [":title"]=>
//   string(3) "Pen"
// }

// replaces all messages:
$messageCart = $messageCart->withMessages(messages: new Messages());

var_dump($messageCart->messages()->has());
// bool(false)
```

## Cart Storage

A storage stores the carts. You choose one, and pass it to the [Cart Middleware](#cart-middleware) or bind it in a container, see [Setting Up the Cart with a Container](#setting-up-the-cart-with-a-container). The [Current Cart](#current-cart) then fetches, creates, updates and deletes the cart of the visitor with it, so you rarely call a storage yourself, e.g. in tests, for a cart without a visitor or to delete the [expired carts](#expired-carts).

| Storage | Keeps the cart | Use it for | Token storage |
|---|---|---|---|
| [In Memory Storage](#in-memory-storage) | for the request only | tests, a "buy now" cart | [In Memory Token Storage](#in-memory-token-storage) |
| [Session Storage](#session-storage) | as long as the session | a simple default without a database | [Cart Id Token Storage](#cart-id-token-storage) or [Session Token Storage](#session-token-storage) |
| [Cookie Storage](#cookie-storage) | in the browser, about 4 KB | a shop without a database, small carts | [Cart Id Token Storage](#cart-id-token-storage) |
| [Repository Storage](#repository-storage) | in a database, with a lifetime | longer lifetimes, abandoned carts in the backend | [Repository Token Storage](#repository-token-storage) |

### Storage Interface

A storage implements the `StorageInterface`: it stores carts by their id and creates them again with the [Cart Factory](#cart-factory). It stores only what [toArray()](#cart-interface) returns, and decides when a cart expires, e.g. a lifetime after its last change. All storages below take an optional lifetime in seconds and a [clock](https://github.com/tobento-ch/service-clock), e.g. a frozen clock to move the time in tests.

All examples below use the [In Memory Storage](#in-memory-storage) with the `$cartFactory` from the [Basic Usage](#basic-usage):

```php
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Storage\StorageInterface;

$storage = new InMemoryStorage(cartFactory: $cartFactory);

var_dump($storage instanceof StorageInterface);
// bool(true)
```

**name**

Returns the name of the storage:

```php
var_dump($storage->name());
// string(8) "inmemory"
```

**createCart**

Returns a new, empty [cart](#cart-interface) with a random id, created now. It is stored by `updateCart()`, so a new cart the customer never changes is never stored:

```php
use Tobento\Service\Cart\CartInterface;

$cart = $storage->createCart();

var_dump($cart instanceof CartInterface);
// bool(true)

var_dump(strlen($cart->id()));
// int(32)
```

**updateCart**

Stores the cart and returns it. If its content changed, the updated date of the returned cart is set to now. Throws a `CartStorageException` if the cart cannot be stored, e.g. on a database error or a cart too large for the [Cookie Storage](#cookie-storage):

```php
use Tobento\Service\Cart\Exception\CartStorageException;
use Tobento\Service\Cart\Item\Item;

$cart = $cart->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

try {
    $cart = $storage->updateCart(cart: $cart);
} catch (CartStorageException $e) {
    // e.g. log it and tell the customer the cart could not be saved
}
```

**fetchCart**

Returns the stored cart with the specified id, its items resolved again. Throws a `CartStorageException` if the cart cannot be returned, more specifically:

- a `CartNotFoundException` if there is none or its stored data is invalid,
- a `CartExpiredException` if it [expired](#expired-carts), deleting it.

```php
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Cart\Exception\CartNotFoundException;
use Tobento\Service\Cart\Exception\CartStorageException;

$storedCart = $storage->fetchCart(id: $cart->id());

var_dump($storedCart->items()->count());
// int(1)

// catching each case:
try {
    $storedCart = $storage->fetchCart(id: 'unknown');
} catch (CartNotFoundException $e) {
    var_dump($e->getMessage());
    // string(24) "Cart [unknown] not found"
} catch (CartExpiredException $e) {
    // expired, and deleted by the storage
}

// or all at once:
try {
    $storedCart = $storage->fetchCart(id: 'unknown');
} catch (CartStorageException $e) {
    var_dump($e->getMessage());
    // string(24) "Cart [unknown] not found"
}
```

**deleteCart**

Deletes the cart, e.g. after the order. Throws a `CartStorageException` if the cart cannot be deleted, e.g. on a database error:

```php
$storage->deleteCart(cart: $cart);
```

### In Memory Storage

The `InMemoryStorage` keeps the carts in memory for the current request only, e.g. for tests or a "buy now" cart:

```php
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Clock\SystemClock;

$storage = new InMemoryStorage(
    // The factory creating the carts, e.g. the $cartFactory from the Basic Usage:
    cartFactory: $cartFactory,
    // The seconds a cart is kept after its last change, null for no expiry:
    lifetime: 3600,
    // The clock, e.g. a frozen clock in tests:
    clock: new SystemClock(),
    // The storage name:
    name: 'inmemory',
);
```

**withClock**

Returns a new storage with the specified [clock](https://github.com/tobento-ch/service-clock) and the same stored carts, e.g. a frozen clock to test the expiry:

```php
use Tobento\Service\Cart\Exception\CartExpiredException;
use Tobento\Service\Clock\FrozenClock;

$cart = $storage->updateCart(cart: $storage->createCart()->withAddedItem(item: new Item(id: '1', cart: 'product')));

$laterStorage = $storage->withClock(clock: new FrozenClock(now: new DateTimeImmutable('+2 hours')));

try {
    $laterStorage->fetchCart(id: $cart->id());
} catch (CartExpiredException $e) {
    var_dump($e->getMessage() === 'Cart ['.$cart->id().'] has expired');
    // bool(true)
}
```

### Session Storage

Requires the [session service](https://github.com/tobento-ch/service-session):

```
composer require tobento/service-session
```

The `SessionStorage` keeps the carts in the session of the [session service](https://github.com/tobento-ch/service-session). A cart lives as long as the session, or shorter with a lifetime. The session is started and saved by the app, e.g. by the session middleware:

```php
use Tobento\Service\Cart\Storage\SessionStorage;
use Tobento\Service\Session\Session;

$session = new Session(name: 'sess');
$session->start();

$storage = new SessionStorage(
    // The session:
    session: $session,
    // The factory creating the carts:
    cartFactory: $cartFactory,
    // The seconds a cart is kept after its last change, null for as long as the session:
    lifetime: null,
    // The clock:
    clock: new SystemClock(),
    // The session key the carts are stored under:
    key: '_carts',
    // The storage name:
    name: 'session',
);

$cart = $storage->updateCart(cart: $storage->createCart()->withAddedItem(item: new Item(id: '1', cart: 'product')));

var_dump(array_keys($session->get(key: '_carts')) === [$cart->id()]);
// bool(true)
```

### Cookie Storage

Requires the [cookie service](https://github.com/tobento-ch/service-cookie):

```
composer require tobento/service-cookie
```

The `CookieStorage` keeps one cart in a cookie of the [cookie service](https://github.com/tobento-ch/service-cookie), e.g. for a shop without a database: nothing is stored on the server. It reads the cart from the incoming cookie values and writes it to the outgoing cookies, which the cookie middleware of the app adds to the response. Encrypt the cookie with the cookies processor of the app. A cookie holds about 4 KB, so a larger cart throws a `CartStorageException`:

```php
use Tobento\Service\Cart\Storage\CookieStorage;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookieValues;

// e.g. set on the request by the cookie middleware:
$cookieValues = new CookieValues(values: []);
$cookies = new Cookies(cookieFactory: new CookieFactory());

$storage = new CookieStorage(
    // The incoming cookie values:
    values: $cookieValues,
    // The outgoing cookies:
    cookies: $cookies,
    // The factory creating the carts:
    cartFactory: $cartFactory,
    // The seconds a cart is kept after its last change, also the cookie lifetime,
    // null for a cookie until the browser is closed:
    lifetime: 604800,
    // The clock:
    clock: new SystemClock(),
    // The cookie name:
    cookieName: 'cart',
    // The maximum bytes of the cart as JSON, before encryption:
    maxBytes: 3000,
    // The storage name:
    name: 'cookie',
);

$cart = $storage->updateCart(cart: $storage->createCart()->withAddedItem(item: new Item(id: '1', cart: 'product')));

var_dump($cookies->get(name: 'cart') !== null);
// bool(true)
```

Use it with the [Cart Id Token Storage](#cart-id-token-storage): the cookie already holds the whole cart, so the cart id gives no more access than the cookie itself.

### Repository Storage

Requires the [repository storage service](https://github.com/tobento-ch/service-repository-storage):

```
composer require tobento/service-repository-storage
```

The `RepositoryStorage` keeps the carts in a database with a repository implementing the `CartRepositoryInterface`, e.g. the `CartRepository` of the [repository storage service](https://github.com/tobento-ch/service-repository-storage). It stores the cart as JSON with its id, its [user id](#cart-interface) and its updated date, so expired carts can be deleted and the carts of a user found by a query. Extend the `CartRepository` to add columns, e.g. an email and a status for abandoned carts, or bind your own `CartRepositoryInterface` in a [container](#setting-up-the-cart-with-a-container):

```php
use Tobento\Service\Cart\Storage\CartRepository;
use Tobento\Service\Cart\Storage\RepositoryStorage;
use Tobento\Service\Storage\InMemoryStorage as StorageInMemory;
use Tobento\Service\Storage\Tables\Tables;

// e.g. a PdoMySqlStorage in production:
$databaseStorage = new StorageInMemory(
    items: [],
    tables: new Tables()->add(table: 'carts', columns: ['id', 'user_id', 'cart', 'updated_at'], primaryKey: 'id'),
);

$storage = new RepositoryStorage(
    // The repository of the carts, a CartRepositoryInterface:
    repository: new CartRepository(storage: $databaseStorage, table: 'carts'),
    // The factory creating the carts:
    cartFactory: $cartFactory,
    // The seconds a cart is kept after its last change, null for no expiry:
    lifetime: 2592000,
    // The clock:
    clock: new SystemClock(),
    // The storage name:
    name: 'repository',
);

$cart = $storage->updateCart(cart: $storage->createCart()->withAddedItem(item: new Item(id: '1', cart: 'product')));

var_dump($storage->fetchCart(id: $cart->id())->items()->count());
// int(1)

// e.g. after the login, the last changed cart of the user:
$cartEntities = $storage->repository()->findAll(
    where: ['user_id' => 5],
    orderBy: ['updated_at' => 'DESC'],
    limit: 1,
);

foreach ($cartEntities as $cartEntity) {
    $userCart = $storage->fetchCart(id: $cartEntity->get('id'));
}
```

### Expired Carts

A storage implementing the `CanDeleteExpiredCarts` interface deletes all expired carts at once, e.g. by a scheduled task running the [Delete Expired Carts Command](#delete-expired-carts-command). The [Repository Storage](#repository-storage) implements it. The other storages delete an expired cart when it is fetched:

```php
use Tobento\Service\Cart\Storage\CanDeleteExpiredCarts;

if ($storage instanceof CanDeleteExpiredCarts) {
    var_dump($storage->deleteExpiredCarts());
    // bool(true)
}
```

## Cart Tokens

The visitor holds a token instead of the cart id: the token points to the cart, so the cart id stays secret. A token can be deleted without deleting the cart, and a new token is issued when another cart is saved, e.g. a cart of the user. The [current cart](#current-cart) uses a [token storage](#token-storages) to keep the tokens and a [token transport](#token-transports) to send them, e.g. by cookie.

### Cart Token Interface

A token implements the `CartTokenInterface`. The default implementation is the `CartToken`:

```php
use Tobento\Service\Cart\Token\CartToken;
use Tobento\Service\Cart\Token\CartTokenInterface;
use Tobento\Service\Cart\Token\SessionTokenStorage;

$token = new CartToken(
    // The token id, held by the visitor:
    id: '8f14e45fceea167a',
    // The id of the cart the token gives access to:
    cartId: 'a3f9c2',
    // The class which issued it, e.g. the token storage:
    issuedBy: SessionTokenStorage::class,
    // When it was issued:
    issuedAt: new DateTimeImmutable('2026-12-01 10:00:00'),
    // When it expires, null for never:
    expiresAt: new DateTimeImmutable('2026-12-31 10:00:00'),
);

var_dump($token instanceof CartTokenInterface);
// bool(true)
```

**id**, **cartId** and **issuedBy**

Return the token id, the id of the cart and the class which issued it, e.g. the token storage:

```php
var_dump($token->id());
// string(16) "8f14e45fceea167a"

var_dump($token->cartId());
// string(6) "a3f9c2"

var_dump($token->issuedBy());
// string(46) "Tobento\Service\Cart\Token\SessionTokenStorage"
```

**issuedAt** and **expiresAt**

Return when the token was issued and when it expires, null for never:

```php
var_dump($token->issuedAt()->format('Y-m-d'));
// string(10) "2026-12-01"

var_dump($token->expiresAt()?->format('Y-m-d'));
// string(10) "2026-12-31"
```

**jsonSerialize**, **fromArray** and **fromJsonString**

Return the token as data to store, and create it again from it, e.g. in a token storage:

```php
$json = json_encode($token);

$storedToken = CartToken::fromJsonString(json: $json);

var_dump($storedToken->cartId());
// string(6) "a3f9c2"

$storedToken = CartToken::fromArray(data: $token->jsonSerialize());

var_dump($storedToken->id());
// string(16) "8f14e45fceea167a"
```

### Token Storages

#### Token Storage Interface

A token storage implements the `TokenStorageInterface`: it creates, fetches and deletes tokens. All examples below use the [In Memory Token Storage](#in-memory-token-storage):

```php
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;

$tokenStorage = new InMemoryTokenStorage();

var_dump($tokenStorage instanceof TokenStorageInterface);
// bool(true)
```

**name**

Returns the name of the token storage, e.g. shown by the [console](#console) command `cart:purge`:

```php
var_dump($tokenStorage->name());
// string(8) "inmemory"
```

**createToken**

Creates and stores a new [token](#cart-token-interface) with a random id for the specified cart:

```php
$token = $tokenStorage->createToken(
    // The id of the cart the token gives access to:
    cartId: 'a3f9c2',
    // When it is issued, null for now:
    issuedAt: null,
    // When it expires, null for never:
    expiresAt: new DateTimeImmutable('+30 days'),
);

var_dump($token instanceof CartTokenInterface);
// bool(true)

var_dump($token->cartId());
// string(6) "a3f9c2"
```

**fetchToken**

Returns the token with the specified id. Throws a `TokenNotFoundException` if there is none, a `TokenExpiredException` if it expired and an `InvalidTokenException` if it is invalid, all extending the `TokenException`:

```php
use Tobento\Service\Cart\Exception\TokenException;

$fetchedToken = $tokenStorage->fetchToken(id: $token->id());

var_dump($fetchedToken->cartId());
// string(6) "a3f9c2"

try {
    $fetchedToken = $tokenStorage->fetchToken(id: 'unknown');
} catch (TokenException $e) {
    var_dump($e::class);
    // string(53) "Tobento\Service\Cart\Exception\TokenNotFoundException"
}
```

**deleteToken**

Deletes the token, e.g. after the order:

```php
$tokenStorage->deleteToken(token: $token);
```

#### In Memory Token Storage

The `InMemoryTokenStorage` keeps the tokens in memory for the current request only, e.g. for tests:

```php
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Clock\SystemClock;

$tokenStorage = new InMemoryTokenStorage(
    // The clock, e.g. a frozen clock in tests:
    clock: new SystemClock(),
    // The stored tokens by id:
    tokens: [],
);
```

#### Session Token Storage

Requires the [session service](https://github.com/tobento-ch/service-session):

```
composer require tobento/service-session
```

The `SessionTokenStorage` keeps the tokens in the session of the [session service](https://github.com/tobento-ch/service-session):

```php
use Tobento\Service\Cart\Token\SessionTokenStorage;

// the $session started in the Session Storage

$tokenStorage = new SessionTokenStorage(
    // The session:
    session: $session,
    // The clock:
    clock: new SystemClock(),
);

var_dump($tokenStorage->name());
// string(7) "session"
```

#### Repository Token Storage

Requires the [repository storage service](https://github.com/tobento-ch/service-repository-storage):

```
composer require tobento/service-repository-storage
```

The `RepositoryTokenStorage` keeps the tokens in a database with a repository implementing the `CartTokenRepositoryInterface`, e.g. the `CartTokenRepository` with the columns `id`, `cart_id`, `token` and `expires_at`:

```php
use Tobento\Service\Cart\Token\CartTokenRepository;
use Tobento\Service\Cart\Token\RepositoryTokenStorage;
use Tobento\Service\Storage\InMemoryStorage as StorageInMemory;
use Tobento\Service\Storage\Tables\Tables;

// e.g. a PdoMySqlStorage in production:
$databaseStorage = new StorageInMemory(
    items: [],
    tables: new Tables()->add(table: 'cart_tokens', columns: ['id', 'cart_id', 'token', 'expires_at'], primaryKey: 'id'),
);

$tokenStorage = new RepositoryTokenStorage(
    // The repository of the tokens, a CartTokenRepositoryInterface:
    repository: new CartTokenRepository(storage: $databaseStorage, table: 'cart_tokens'),
    // The clock:
    clock: new SystemClock(),
    // The token storage name:
    name: 'repository',
);

$token = $tokenStorage->createToken(cartId: 'a3f9c2');

var_dump($tokenStorage->fetchToken(id: $token->id())->cartId());
// string(6) "a3f9c2"
```

**deleteCartTokens**

Deletes all tokens of the specified cart, e.g. when the cart is deleted:

```php
$tokenStorage->deleteCartTokens(cartId: 'a3f9c2');
```

#### Cart Id Token Storage

The `CartIdTokenStorage` stores nothing: the token id is the cart id. Use it with the [Cookie Storage](#cookie-storage) or the [Session Storage](#session-storage), where a cart is only reachable with the visitor's own cookie or session, so the cart id gives no more access than these. With the [Repository Storage](#repository-storage) use a real token storage, as it keeps the cart id secret:

```php
use Tobento\Service\Cart\Token\CartIdTokenStorage;

$tokenStorage = new CartIdTokenStorage(clock: new SystemClock());

$token = $tokenStorage->createToken(cartId: 'a3f9c2');

var_dump($token->id());
// string(6) "a3f9c2"
```

#### Expired Tokens

A token storage implementing the `CanDeleteExpiredTokens` interface deletes all expired tokens at once, e.g. by a scheduled task. The [Repository Token Storage](#repository-token-storage) implements it:

```php
use Tobento\Service\Cart\Token\CanDeleteExpiredTokens;

$tokenStorage = new RepositoryTokenStorage(repository: new CartTokenRepository(storage: $databaseStorage, table: 'cart_tokens'));

if ($tokenStorage instanceof CanDeleteExpiredTokens) {
    var_dump($tokenStorage->deleteExpiredTokens());
    // bool(true)
}
```

### Token Transports

#### Token Transport Interface

Requires the PSR-7 messages and a PSR-7 implementation, e.g. [Nyholm PSR-7](https://github.com/Nyholm/psr7):

```
composer require psr/http-message nyholm/psr7
```

A token transport implements the `TokenTransportInterface`: it reads the token id from the request and sends the token with the response, using PSR-7 messages. All examples below use the [Header Transport](#header-transport) and the [Nyholm PSR-7](https://github.com/Nyholm/psr7) messages:

```php
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Tobento\Service\Cart\Token\HeaderTransport;
use Tobento\Service\Cart\Token\SessionTokenStorage;
use Tobento\Service\Cart\Token\TokenTransportInterface;

$tokenTransport = new HeaderTransport();

var_dump($tokenTransport instanceof TokenTransportInterface);
// bool(true)

$token = new CartToken(id: '8f14e45fceea167a', cartId: 'a3f9c2', issuedBy: SessionTokenStorage::class, issuedAt: new DateTimeImmutable());
```

**name**

Returns the name of the transport:

```php
var_dump($tokenTransport->name());
// string(6) "header"
```

**fetchTokenId**

Returns the token id of the request, null if none:

```php
$request = new ServerRequest(method: 'GET', uri: '/cart', headers: ['X-Cart-Token' => '8f14e45fceea167a']);

var_dump($tokenTransport->fetchTokenId(request: $request));
// string(16) "8f14e45fceea167a"
```

**commitToken**

Returns the response with the token, e.g. a new token after the first item added:

```php
$response = $tokenTransport->commitToken(
    token: $token,
    request: new ServerRequest(method: 'POST', uri: '/cart'),
    response: new Response(),
);

var_dump($response->getHeaderLine('X-Cart-Token'));
// string(16) "8f14e45fceea167a"
```

**removeToken**

Returns the response with the token removed, e.g. after the order:

```php
$response = $tokenTransport->removeToken(token: $token, request: $request, response: new Response());
```

#### Cookie Transport

Requires the [cookie service](https://github.com/tobento-ch/service-cookie):

```
composer require tobento/service-cookie
```

The `CookieTransport` sends the token in a cookie of the [cookie service](https://github.com/tobento-ch/service-cookie), e.g. for a web shop. It uses the cookie values and cookies set on the request by the cookie middleware:

```php
use Tobento\Service\Cart\Token\CookieTransport;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;
use Tobento\Service\Cookie\CookieValuesInterface;

$tokenTransport = new CookieTransport(
    // The clock:
    clock: new SystemClock(),
    // The cookie name:
    cookieName: 'cart_token',
    // The cookie lifetime in seconds if the token never expires, null until the browser is closed:
    lifetime: null,
    // The cookie path, domain and secure flag, null for the defaults of the cookie factory:
    path: null,
    domain: null,
    secure: null,
    // If the cookie is for http only, not for JavaScript:
    httpOnly: true,
    // The same site value, null for the default of the cookie factory:
    sameSite: null,
);

// set by the cookie middleware:
$cookies = new Cookies(cookieFactory: new CookieFactory());

$request = new ServerRequest(method: 'GET', uri: '/cart')
    ->withAttribute(CookieValuesInterface::class, new CookieValues(values: ['cart_token' => '8f14e45fceea167a']))
    ->withAttribute(CookiesInterface::class, $cookies);

var_dump($tokenTransport->fetchTokenId(request: $request));
// string(16) "8f14e45fceea167a"

$response = $tokenTransport->commitToken(token: $token, request: $request, response: new Response());

var_dump($cookies->get(name: 'cart_token')?->value());
// string(16) "8f14e45fceea167a"
```

#### Header Transport

The `HeaderTransport` sends the token in a header, e.g. for an app or an api. The client sends it back with every request:

```php
$tokenTransport = new HeaderTransport(
    // The transport name:
    name: 'header',
    // The header name:
    headerName: 'X-Cart-Token',
);
```

#### Token Transport Collection

The `TokenTransports` combines several transports into one, e.g. a cookie for the web shop and a header for an app. It fetches the token id by the first transport finding one, and commits the token by it:

```php
use Tobento\Service\Cart\Token\TokenTransports;
use Tobento\Service\Cart\Token\TokenTransportsInterface;

$tokenTransports = new TokenTransports(
    new CookieTransport(cookieName: 'cart_token'),
    new HeaderTransport(headerName: 'X-Cart-Token'),
);

var_dump($tokenTransports instanceof TokenTransportsInterface);
// bool(true)

var_dump($tokenTransports instanceof TokenTransportInterface);
// bool(true)

$request = new ServerRequest(method: 'GET', uri: '/cart', headers: ['X-Cart-Token' => '8f14e45fceea167a']);

var_dump($tokenTransports->fetchTokenId(request: $request));
// string(16) "8f14e45fceea167a"

var_dump($tokenTransports->name());
// string(6) "header"
```

**add**, **register**, **has** and **get**

Add a transport, or register one created on first use, and return it by its name. `get()` throws a `TokenTransportException` if it does not exist:

```php
$tokenTransports = new TokenTransports();

$tokenTransports->add(transport: new HeaderTransport());

$tokenTransports->register(name: 'cookie', transport: fn (string $name): TokenTransportInterface => new CookieTransport());

var_dump($tokenTransports->has(name: 'cookie'));
// bool(true)

var_dump($tokenTransports->get(name: 'cookie') instanceof CookieTransport);
// bool(true)
```

**only**

Returns a new collection with the specified transports only, e.g. the header for the api routes:

```php
$apiTransport = $tokenTransports->only(names: ['header']);

var_dump($apiTransport->has(name: 'cookie'));
// bool(false)
```

## Current Cart

### Current Cart Interface

The current cart is the cart of the current visitor, implementing the `CurrentCartInterface`. The default implementation `CurrentCart` uses a [storage](#cart-storage) and a [token storage](#token-storages): it is started by the token id of the request, loads the token and the cart on first use, and stores the changes after the response. The [Cart Middleware](#cart-middleware) does the starting and the storing.

All examples below use this current cart, with the `$cartFactory` from the [Basic Usage](#basic-usage):

```php
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Storage\InMemoryStorage;
use Tobento\Service\Cart\Token\InMemoryTokenStorage;
use Tobento\Service\Clock\SystemClock;

$storage = new InMemoryStorage(cartFactory: $cartFactory);
$tokenStorage = new InMemoryTokenStorage();

$currentCart = new CurrentCart(
    // The cart storage:
    storage: $storage,
    // The token storage:
    tokenStorage: $tokenStorage,
    // The seconds a new token is valid, null for no expiry:
    tokenLifetime: 2592000,
    // The clock:
    clock: new SystemClock(),
);

var_dump($currentCart instanceof CurrentCartInterface);
// bool(true)
```

**cart**

Returns the [cart](#cart-interface) of the visitor, a new empty cart if the visitor has none yet:

```php
use Tobento\Service\Cart\CartInterface;

$cart = $currentCart->cart();

var_dump($cart instanceof CartInterface);
// bool(true)
```

**save**

Sets the changed cart, stored after the response. A new cart is stored only when saved, so a visitor only looking around gets no cart:

```php
use Tobento\Service\Cart\Item\Item;

$cart = $currentCart->cart()->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

$currentCart->save(cart: $cart);

var_dump($currentCart->cart()->items()->count());
// int(1)
```

**token**

Returns the [token](#cart-token-interface) the cart was found by, null if none, e.g. for a new visitor:

```php
var_dump($currentCart->token());
// NULL
```

**delete**

Deletes the cart and its token after the response, e.g. after the order:

```php
$currentCart->delete();
```

**start** and **persist**

Used by the [Cart Middleware](#cart-middleware): `start()` sets the token id of the request, null if none, and resets the cart of a previous request. `persist()` stores or deletes the cart after the response. It returns a `PersistResultInterface` with the token to send to the visitor and the token to remove, each null if none:

```php
use Tobento\Service\Cart\PersistResultInterface;
use Tobento\Service\Cart\Token\CartTokenInterface;

$currentCart = new CurrentCart(storage: $storage, tokenStorage: $tokenStorage);

$currentCart->save(cart: $currentCart->cart()->withAddedItem(item: new Item(id: '1', cart: 'product')));

$result = $currentCart->persist();

var_dump($result instanceof PersistResultInterface);
// bool(true)

$token = $result->tokenToCommit();

var_dump($token instanceof CartTokenInterface);
// bool(true)

// the next request of the visitor:
$nextCurrentCart = new CurrentCart(storage: $storage, tokenStorage: $tokenStorage);
$nextCurrentCart->start(tokenId: $token->id());

var_dump($nextCurrentCart->cart()->items()->count());
// int(1)
```

An unknown or expired token gives a new empty cart, and the result has the token to remove, so the middleware removes it from the visitor:

```php
$nextCurrentCart = new CurrentCart(storage: $storage, tokenStorage: $tokenStorage);
$nextCurrentCart->start(tokenId: 'unknown');

var_dump($nextCurrentCart->cart()->items()->count());
// int(0)

var_dump($nextCurrentCart->persist()->tokenToRemove()?->id());
// string(7) "unknown"
```

### Cart Middleware

Requires the PSR-15 middleware interfaces and a PSR-7 implementation, e.g. [Nyholm PSR-7](https://github.com/Nyholm/psr7):

```
composer require psr/http-message psr/http-server-handler psr/http-server-middleware nyholm/psr7
```

The `Cart` middleware is a PSR-15 middleware. It reads the token id with the [token transport](#token-transports), starts the [current cart](#current-cart-interface) and adds it to the request attributes by the `CurrentCartInterface` class name. After the response, it stores the cart and sends the token, or removes it. Create the middleware with a new current cart per request:

```php
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\Middleware\Cart;
use Tobento\Service\Cart\Token\HeaderTransport;

$middleware = new Cart(
    // The current cart, see Current Cart:
    currentCart: new CurrentCart(storage: $storage, tokenStorage: $tokenStorage, tokenLifetime: 2592000),
    // The token transport:
    tokenTransport: new HeaderTransport(),
);

// e.g. the controller adding an item:
$handler = new class() implements RequestHandlerInterface {
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $currentCart = $request->getAttribute(CurrentCartInterface::class);
        $cart = $currentCart->cart()->withAddedItem(item: new Item(id: '1', cart: 'product'));
        $currentCart->save(cart: $cart);
        return new Response();
    }
};

$response = $middleware->process(request: new ServerRequest(method: 'POST', uri: '/cart'), handler: $handler);

var_dump(strlen($response->getHeaderLine('X-Cart-Token')));
// int(128)
```

In an app, bind the current cart in the container, so the middleware and your handlers share it, e.g. for a mini cart in a view, see [Setting Up the Cart with a Container](#setting-up-the-cart-with-a-container).

## Items

An item is what the customer chose: an id, e.g. a product id, the key of its [item cart](#item-carts), a quantity and [attributes](#item-attribute-interface), e.g. a chosen color. Only this is stored. When the cart is calculated, its item cart resolves it to a [resolved item](#resolved-item-interface) with a title, a price and a total.

### Item Factory

The `ItemFactory` creates [items](#item-interface) from data of a form or from stored data, implementing the `ItemFactoryInterface`. It checks only the format: the item cart checks the item when it is added. It needs the [item carts](#item-cart-collection) to check the item cart key:

```php
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Item\ItemFactoryInterface;

// with your item carts added, e.g. the ProductItemCart of the Basic Usage:
$itemCarts = new ItemCarts();

$itemFactory = new ItemFactory(
    // The item carts, an item with an item cart key not added is invalid:
    itemCarts: $itemCarts,
);

var_dump($itemFactory instanceof ItemFactoryInterface);
// bool(true)
```

**createItemFromArray**

Creates an item implementing the [`ItemInterface`](#item-interface), e.g. from the add form of a product page. The attributes come by type and key from a form, e.g. `attributes[option][color]`, or as stored. Returns null if the data is invalid, e.g. a quantity below 1 or an unknown item cart:

```php
use Tobento\Service\Cart\Item\ItemInterface;

$item = $itemFactory->createItemFromArray(data: [
    'id' => '1',
    'cart' => 'product',
    'quantity' => '2',
    'attributes' => ['option' => ['color' => 'red']],
]);

var_dump($item instanceof ItemInterface);
// bool(true)

var_dump($item->quantity());
// int(2)

var_dump($itemFactory->createItemFromArray(data: ['id' => '1', 'cart' => 'unknown']));
// NULL
```

### Item Interface

An item implements the `ItemInterface`. The default implementation is the `Item`:

```php
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ItemAttributes;

$item = new Item(
    // The id of the purchasable, e.g. the product id:
    id: '1',
    // The key of its item cart:
    cart: 'product',
    // The quantity, at least 1:
    quantity: 2,
    // The attributes, e.g. a chosen color:
    attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')),
    // The key, null to create it from the item cart, the id and the stored attributes:
    key: null,
);

var_dump($item instanceof ItemInterface);
// bool(true)
```

Throws an `InvalidArgumentException` if the id or the item cart is empty, or the quantity is below 1.

**key** and **withKey**

Return the key of the item, unique in the cart. It is created from the item cart, the id and the stored attributes, so the same product in another color is another item. Adding an item with the same key adds the quantity:

```php
var_dump($item->key());
// string(20) "product-1.a-a8838f4c"

var_dump(new Item(id: '1', cart: 'product')->key());
// string(9) "product-1"

$keyedItem = $item->withKey(key: 'product-1-red');

var_dump($keyedItem->key());
// string(13) "product-1-red"
```

**id** and **cart**

Return the id of the purchasable and the key of its [item cart](#item-carts):

```php
var_dump($item->id());
// string(1) "1"

var_dump($item->cart());
// string(7) "product"
```

**quantity** and **withQuantity**

Return the quantity and a new item with another quantity, e.g. changed on the cart page:

```php
var_dump($item->withQuantity(quantity: 5)->quantity());
// int(5)
```

**attributes** and **withAttributes**

Return the [attributes](#item-attribute-collection) and a new item with other attributes:

```php
use Tobento\Service\Cart\Item\ItemAttributesInterface;

$attributes = $item->attributes();

var_dump($attributes instanceof ItemAttributesInterface);
// bool(true)

var_dump($attributes->get(type: 'option', key: 'color')->value());
// string(3) "red"

$plainItem = $item->withAttributes(attributes: new ItemAttributes());
```

**toArray**

Returns the data to store, with the storable attributes only:

```php
var_dump($item->toArray());
// array(4) {
//   ["id"]=>
//   string(1) "1"
//   ["cart"]=>
//   string(7) "product"
//   ["quantity"]=>
//   int(2)
//   ["attributes"]=>
//   array(1) {
//     [0]=>
//     array(11) {
//       ["type"]=>
//       string(6) "option"
//       ["key"]=>
//       string(5) "color"
//       ["value"]=>
//       string(3) "red"
//       ["name"]=>
//       string(0) ""
//       ["display_value"]=>
//       string(0) ""
//       ["public"]=>
//       bool(false)
//       ["priority"]=>
//       int(0)
//       ["storable"]=>
//       bool(true)
//       ["price"]=>
//       NULL
//       ["total"]=>
//       NULL
//       ["meta"]=>
//       array(0) {
//       }
//     }
//   }
// }
```

### Resolved Item Interface

A resolved item implements the `ResolvedItemInterface`, extending the [`ItemInterface`](#item-interface). It is the item checked by its [item cart](#item-carts), with a title, a price and a total. The cart holds only resolved items. The default implementation is the `ResolvedItem`, usually created from the item by `fromItem()` in an [item cart](#abstract-item-cart):

```php
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Money\Price\PriceCalculator;

// the $priceFactory from the Basic Usage

$price = $priceFactory->createPrice(gross: '4.50');

$resolvedItem = ResolvedItem::fromItem(
    // The item as chosen by the customer:
    item: $item,
    // The title, e.g. of the product:
    title: 'Pen',
    // The price of one piece:
    price: $price,
    // The total of the quantity:
    total: new PriceCalculator()->multiply(price: $price, quantity: $item->quantity()),
);

var_dump($resolvedItem instanceof ResolvedItemInterface);
// bool(true)
```

The constructor takes all values at once, with the same id, cart, quantity, attributes and key as the [`Item`](#item-interface):

```php
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Message\Messages;

$resolvedItem = new ResolvedItem(
    id: '1',
    cart: 'product',
    title: 'Pen',
    price: $price,
    total: new PriceCalculator()->multiply(price: $price, quantity: 2),
    quantity: 2,
    attributes: new ItemAttributes(),
    key: null,
    // The purchasable, e.g. the product, null for none:
    purchasable: null,
    // The image, e.g. a picture of the product, null for none:
    image: null,
    // If it can be ordered, e.g. false if out of stock:
    orderable: true,
    // If the quantity can be changed:
    updatable: true,
    // If it can be removed:
    removable: true,
    // The shipping it allows, e.g. not required for a licence:
    shipping: new Shipping(required: true),
    // The payment it allows:
    payment: new Payment(),
    // Messages for the item, e.g. "Only 3 left in stock.":
    messages: new Messages(),
);
```

**title** and **withTitle**

Return the title and a new item with another title:

```php
var_dump($resolvedItem->title());
// string(3) "Pen"

var_dump($resolvedItem->withTitle(title: 'Blue pen')->title());
// string(8) "Blue pen"
```

**price**, **withPrice**, **total** and **withTotal**

Return the price of one piece and the total of the quantity, as prices implementing the `PriceInterface` of the [money service](https://github.com/tobento-ch/service-money). A modifier may change them, e.g. a campaign price:

```php
var_dump($resolvedItem->price()->gross()->value());
// string(4) "4.50"

var_dump($resolvedItem->total()->gross()->value());
// string(4) "9.00"

$discountedItem = $resolvedItem
    ->withPrice(price: $priceFactory->createPrice(gross: '4.00'))
    ->withTotal(total: $priceFactory->createPrice(gross: '8.00'));

var_dump($discountedItem->price()->gross()->value());
// string(4) "4.00"

var_dump($discountedItem->total()->gross()->value());
// string(4) "8.00"
```

**purchasable** and **withPurchasable**

Return the purchasable the item stands for, e.g. the product, null if none. Views use it, e.g. for a link to the product page:

```php
var_dump($resolvedItem->purchasable());
// NULL

// e.g. the product of your shop:
$product = new class() {
    public function url(): string
    {
        return '/products/pen';
    }
};

$productItem = $resolvedItem->withPurchasable(purchasable: $product);

var_dump($productItem->purchasable() === $product);
// bool(true)
```

**image** and **withImage**

Return the image as a `Stringable` to render, e.g. a picture of the product, null if none. It must be safe HTML. Tobento views print it with `$view->esc()`, which escapes anything that isn't `Htmlable`, so use an `Htmlable` image, e.g. a renderable of the [renderable service](https://github.com/tobento-ch/service-renderable) such as its [Picture](https://github.com/tobento-ch/service-renderable#picture), as app-commerce does for the product images:

```php
use Tobento\Service\Support\HtmlString;

var_dump($resolvedItem->image());
// NULL

// Htmlable, so also printed as is by $view->esc(), e.g. a picture of the renderable service:
$imageItem = $resolvedItem->withImage(image: new HtmlString('<img src="/images/pen.jpg" alt="Pen">'));

echo $imageItem->image();
// <img src="/images/pen.jpg" alt="Pen">
```

**orderable**, **updatable** and **removable**

Return whether the item can be ordered, whether its quantity can be changed and whether it can be removed. E.g. an item out of stock is not orderable, and a gift of a promotion is neither updatable nor removable:

```php
var_dump($resolvedItem->orderable());
// bool(true)

$giftItem = $resolvedItem->withUpdatable(updatable: false)->withRemovable(removable: false);

var_dump($giftItem->updatable(), $giftItem->removable());
// bool(false)
// bool(false)

var_dump($resolvedItem->withOrderable(orderable: false)->orderable());
// bool(false)
```

**shipping**, **withShipping**, **payment** and **withPayment**

Return the [shipping](#shipping-interface) and the [payment](#payment-interface) the item allows. The cart merges them from all items:

```php
use Tobento\Service\Cart\Method\Methods;

var_dump($resolvedItem->shipping()->required());
// bool(true)

$licenceItem = $resolvedItem->withShipping(shipping: new Shipping(required: false));

var_dump($licenceItem->shipping()->required());
// bool(false)

var_dump($resolvedItem->payment()->allows(method: 'invoice'));
// bool(true)

$cardItem = $resolvedItem->withPayment(payment: new Payment(methods: new Methods(excluded: ['invoice'])));

var_dump($cardItem->payment()->allows(method: 'invoice'));
// bool(false)
```

**messages** and **withMessages**

Return the messages of the item, e.g. a hint shown below it, implementing the `MessagesInterface` of the [message service](https://github.com/tobento-ch/service-message):

```php
use Tobento\Service\Message\Messages;

$messages = new Messages();
$messages->add(level: 'info', message: 'Only :number left in stock.', parameters: [':number' => 3]);

$resolvedItem = $resolvedItem->withMessages(messages: $messages);

var_dump($resolvedItem->messages()->first()->message());
// string(27) "Only :number left in stock."
```

### Item Collection

The `Items` is a collection of [resolved items](#resolved-item-interface) keyed by their key, implementing the `ItemsInterface`. The cart returns it for its [items](#cart-interface). The collection is immutable: `withItem()`, `without()` and `latest()` return a new collection, and the original stays unchanged:

```php
use Tobento\Service\Cart\Item\Items;
use Tobento\Service\Cart\Item\ItemsInterface;

$pen = ResolvedItem::fromItem(item: new Item(id: '1', cart: 'product', quantity: 2), title: 'Pen', price: $price, total: new PriceCalculator()->multiply(price: $price, quantity: 2));
$ink = ResolvedItem::fromItem(item: new Item(id: '2', cart: 'product'), title: 'Ink', price: $price, total: $price);

$items = new Items($pen, $ink);

var_dump($items instanceof ItemsInterface);
// bool(true)
```

**withItem**, **without**, **has** and **get**

Set, remove, check and return an item by its key. `withItem()` and `without()` return a new collection, so assign the result:

```php
$items = $items->withItem(item: $pen->withQuantity(quantity: 3));

var_dump($items->get(key: 'product-1')->quantity());
// int(3)

var_dump($items->without(key: 'product-2')->has(key: 'product-2'));
// bool(false)

var_dump($items->get(key: 'unknown'));
// NULL
```

**all**, **count** and iterating

Return all items keyed by their key, and the number of items:

```php
var_dump(array_keys($items->all()));
// array(2) {
//   [0]=>
//   string(9) "product-1"
//   [1]=>
//   string(9) "product-2"
// }

var_dump($items->count());
// int(2)

foreach ($items as $key => $item) {
    echo $key.': '.$item->title().PHP_EOL;
}
// product-1: Pen
// product-2: Ink
```

**latest**

Returns the latest added items only, the newest first, e.g. for a mini cart:

```php
var_dump(array_keys($items->latest(number: 1)->all()));
// array(1) {
//   [0]=>
//   string(9) "product-2"
// }
```

**orderable**

Returns true if there are items and all of them are [orderable](#resolved-item-interface), otherwise false, e.g. an item out of stock. The cart is orderable if its items are:

```php
var_dump($items->orderable());
// bool(true)

$outOfStockItems = $items->withItem(item: $ink->withOrderable(orderable: false));

var_dump($outOfStockItems->orderable());
// bool(false)

var_dump(new Items()->orderable());
// bool(false)
```

**totals**

Returns the total of each item keyed by the item key, as [line prices](https://github.com/tobento-ch/service-money#line-prices) of the money service, e.g. to sum them or for a tax breakdown:

```php
$itemsTotal = new PriceCalculator()->sum($items->totals());

var_dump($itemsTotal->gross()->value());
// string(5) "13.50"
```

**toArray**

Returns the data of all items to store:

```php
var_dump(count($items->toArray()));
// int(2)
```

### Item Attribute Interface

An attribute implements the `ItemAttributeInterface`: a chosen option, an input of the customer or data of the item cart, e.g. a color, a domain or a discount of a promotion. The type, the key and the value are stored and make the [key](#item-interface) of the item. The item cart sets the rest when resolving, e.g. the name, the value to display and a surcharge. The default implementation is the `ItemAttribute`:

```php
use Tobento\Service\Cart\Item\ItemAttributeInterface;

$attribute = new ItemAttribute(
    // The type, e.g. 'option' (chosen), 'input' (entered by the customer) or 'data' (internal):
    type: 'option',
    // The key, unique per type, e.g. an option name id or 'color':
    key: 'color',
    // The value, e.g. an option value id or 'red': a scalar, null or an array of those:
    value: 'red',
    // The name for display:
    name: 'Color',
    // The value for display, may have several lines:
    displayValue: 'Red',
    // If it is shown to the customer, e.g. in the cart, the order and its mails:
    public: true,
    // The display order, higher first:
    priority: 10,
    // If it is stored with the item and part of its key, false e.g. for a surcharge added when resolving:
    storable: true,
    // The surcharge per piece, null for none:
    price: $priceFactory->createPrice(gross: '0.50'),
    // The surcharge for the item quantity, null for none:
    total: $priceFactory->createPrice(gross: '1.00'),
    // The image, e.g. a picture of the chosen option, null for none. Not stored:
    image: null,
    // More information, e.g. for the display:
    meta: ['display' => 'badge'],
);

var_dump($attribute instanceof ItemAttributeInterface);
// bool(true)
```

Throws an `InvalidArgumentException` if the type is empty or the value not storable.

**type**, **key** and **value**

Return the stored type, key and value. The value may come from a form or storage, so check its type before using it:

```php
var_dump($attribute->type());
// string(6) "option"

var_dump($attribute->key());
// string(5) "color"

var_dump($attribute->value());
// string(3) "red"
```

**name**, **withName**, **displayValue** and **withDisplayValue**

Return the name and the value for display, set by the item cart:

```php
var_dump($attribute->name().': '.$attribute->displayValue());
// string(10) "Color: Red"

var_dump($attribute->withName(name: 'Colour')->name());
// string(6) "Colour"

var_dump($attribute->withDisplayValue(displayValue: 'Dark red')->displayValue());
// string(8) "Dark red"
```

**public**, **withPublic**, **storable**, **withStorable**, **priority** and **withPriority**

Return whether the attribute is shown to the customer, whether it is stored, and its display order:

```php
var_dump($attribute->public());
// bool(true)

var_dump($attribute->withPublic(public: false)->public());
// bool(false)

var_dump($attribute->storable());
// bool(true)

var_dump($attribute->withStorable(storable: false)->storable());
// bool(false)

var_dump($attribute->withPriority(priority: 20)->priority());
// int(20)
```

**price**, **withPrice**, **total** and **withTotal**

Return the surcharge per piece and for the item quantity, null if none. A negative total is a discount, e.g. of a "2 for 1":

```php
var_dump($attribute->price()?->gross()->value());
// string(4) "0.50"

var_dump($attribute->total()?->gross()->value());
// string(4) "1.00"

// e.g. a "2 for 1" of a promotion:
$discountedAttribute = $attribute
    ->withPrice(price: $priceFactory->createPrice(gross: '0.00'))
    ->withTotal(total: $priceFactory->createPrice(gross: '-1.00'));

var_dump($discountedAttribute->total()?->gross()->value());
// string(5) "-1.00"

var_dump($attribute->withTotal(total: null)->total());
// NULL
```

**image** and **withImage**

Return the image as a `Stringable` to render, e.g. a picture of the chosen option, null if none. It is not stored. It must be safe HTML. Tobento views print it with `$view->esc()`, which escapes anything that isn't `Htmlable`, so use an `Htmlable` image, e.g. a renderable of the [renderable service](https://github.com/tobento-ch/service-renderable) such as its [Picture](https://github.com/tobento-ch/service-renderable#picture), as app-commerce does for the product images:

```php
use Tobento\Service\Support\HtmlString;

var_dump($attribute->image());
// NULL

// Htmlable, so also printed as is by $view->esc(), e.g. a picture of the renderable service:
$imageAttribute = $attribute->withImage(image: new HtmlString('<img src="/images/red.jpg" alt="Red">'));

echo $imageAttribute->image();
// <img src="/images/red.jpg" alt="Red">
```

**meta** and **withMeta**

Return more information as typed data of the [collection service](https://github.com/tobento-ch/service-collection), e.g. how to display it:

```php
var_dump($attribute->meta()->string(key: 'display'));
// string(5) "badge"

var_dump($attribute->withMeta(meta: ['display' => 'line'])->meta()->string(key: 'display'));
// string(4) "line"
```

**toArray**

Returns the attribute as array, without the image:

```php
var_dump(array_keys($attribute->toArray()));
// array(11) {
//   [0]=>
//   string(4) "type"
//   [1]=>
//   string(3) "key"
//   [2]=>
//   string(5) "value"
//   [3]=>
//   string(4) "name"
//   [4]=>
//   string(13) "display_value"
//   [5]=>
//   string(6) "public"
//   [6]=>
//   string(8) "priority"
//   [7]=>
//   string(8) "storable"
//   [8]=>
//   string(5) "price"
//   [9]=>
//   string(5) "total"
//   [10]=>
//   string(4) "meta"
// }
```

### Item Attribute Collection

The `ItemAttributes` is a collection of [attributes](#item-attribute-interface), unique by type and key, implementing the `ItemAttributesInterface`. The collection is immutable: `with()`, `without()`, and the filter, map and sort methods return a new collection, and the original stays unchanged:

```php
use Tobento\Service\Cart\Item\ItemAttributesInterface;

$attributes = new ItemAttributes(
    new ItemAttribute(type: 'option', key: 'color', value: 'red', name: 'Color', displayValue: 'Red', public: true, priority: 10),
    new ItemAttribute(type: 'input', key: 'text', value: 'Happy birthday', name: 'Card text', displayValue: 'Happy birthday', public: true, priority: 20),
    new ItemAttribute(type: 'data', key: 'source', value: 'newsletter', storable: false),
);

var_dump($attributes instanceof ItemAttributesInterface);
// bool(true)
```

**get**, **has**, **with** and **without**

Return, check, add and remove an attribute by type and key. `with()` and `without()` return a new collection, and `with()` replaces an attribute with the same type and key:

```php
var_dump($attributes->get(type: 'option', key: 'color')->displayValue());
// string(3) "Red"

var_dump($attributes->has(type: 'option', key: 'size'));
// bool(false)

$changedAttributes = $attributes->with(new ItemAttribute(type: 'option', key: 'color', value: 'blue'));

var_dump($changedAttributes->get(type: 'option', key: 'color')->value());
// string(4) "blue"

// the original is unchanged:
var_dump($attributes->get(type: 'option', key: 'color')->value());
// string(3) "red"

var_dump($attributes->without(type: 'data', key: 'source')->has(type: 'data', key: 'source'));
// bool(false)
```

**filter**, **filterType**, **filterPublic** and **filterStorable**

Return new collections with the matching attributes only, e.g. the public ones for the views:

```php
var_dump($attributes->filterType('option', 'input')->count());
// int(2)

var_dump($attributes->filterPublic()->count());
// int(2)

var_dump($attributes->filterPublic(public: false)->count());
// int(1)

var_dump($attributes->filterStorable(storable: false)->count());
// int(1)

var_dump($attributes->filter(callback: fn (ItemAttributeInterface $attribute): bool => $attribute->priority() > 10)->count());
// int(1)
```

**map**, **sort** and **sortByPriority**

Return new collections with the attributes changed or sorted. `sortByPriority()` sorts the higher priority first, e.g. for the views:

```php
foreach ($attributes->filterPublic()->sortByPriority() as $attribute) {
    echo $attribute->name().': '.$attribute->displayValue().PHP_EOL;
}
// Card text: Happy birthday
// Color: Red

$upperAttributes = $attributes->map(callback: fn (ItemAttributeInterface $attribute): ItemAttributeInterface => $attribute->withDisplayValue(displayValue: strtoupper($attribute->displayValue())));

var_dump($upperAttributes->get(type: 'option', key: 'color')->displayValue());
// string(3) "RED"

$sortedAttributes = $attributes->sort(callback: fn (ItemAttributeInterface $a, ItemAttributeInterface $b): int => strcmp($a->name(), $b->name()));

var_dump(array_keys($sortedAttributes->all()));
// array(3) {
//   [0]=>
//   string(11) "data.source"
//   [1]=>
//   string(10) "input.text"
//   [2]=>
//   string(12) "option.color"
// }
```

**empty**, **count**, **all**, iterating, **toArray** and **jsonSerialize**

Return whether there are no attributes, the number of attributes, all attributes keyed by type and key, and the attributes as list of arrays to store, also as JSON:

```php
var_dump($attributes->empty());
// bool(false)

var_dump($attributes->count());
// int(3)

var_dump(array_keys($attributes->all()));
// array(3) {
//   [0]=>
//   string(12) "option.color"
//   [1]=>
//   string(10) "input.text"
//   [2]=>
//   string(11) "data.source"
// }

foreach ($attributes as $key => $attribute) {
    echo $key.': '.$attribute->value().PHP_EOL;
}
// option.color: red
// input.text: Happy birthday
// data.source: newsletter

var_dump(count($attributes->toArray()));
// int(3)

echo json_encode($attributes->filterType('option'));
// [{"type":"option","key":"color","value":"red","name":"Color","display_value":"Red","public":true,"priority":10,"storable":true,"price":null,"total":null,"meta":[]}]
```

### Dropped Items

The `DroppedItems` holds the items dropped when a cart was loaded, implementing the `DroppedItemsInterface`, e.g. a product no longer available. The items are as stored, not resolved, so they have no title and no price. The cart returns them by [droppedItems()](#cart-interface), with the reasons in their messages, e.g. to tell the customer:

```php
use Tobento\Service\Cart\Item\DroppedItems;
use Tobento\Service\Cart\Item\DroppedItemsInterface;

$messages = new Messages();
$messages->add(level: 'error', message: 'The product was not found.');

$droppedItems = new DroppedItems()->withItem(item: new Item(id: '9', cart: 'product'), messages: $messages);

var_dump($droppedItems instanceof DroppedItemsInterface);
// bool(true)

var_dump($droppedItems->has(key: 'product-9'));
// bool(true)

var_dump($droppedItems->get(key: 'product-9')?->id());
// string(1) "9"

var_dump($droppedItems->count());
// int(1)

foreach ($droppedItems->messages()->all() as $message) {
    var_dump($message->message());
    // string(26) "The product was not found."
}
```

## Item Carts

An item cart resolves the items of one kind of purchasable, e.g. products, gift cards or licences. It checks an item and sets its title, price and total, or refuses it with a reason. It also checks the [attributes](#item-attribute-interface) of an item, as only it knows the product. The [item factory](#item-factory) checks their format only, so refuse any attribute the product does not have, e.g. from a manipulated form. Each item stores the key of its item cart, so the cart asks the same item cart when the item is loaded again.

### Item Cart Interface

An item cart implements the `ItemCartInterface` with three methods. `add()` gets the item as added, `update()` with its final quantity. Both return it [resolved](#resolved-item-interface). If the item cannot be added or updated, they add the reason to the [messages](#cart-messages) of the cart and return null. `remove()` decides if an added item may be removed. The cart they get is for reading only, e.g. to check an item already added: they add messages to it, but do not change it otherwise.

**add**

Returns the item added by the customer, resolved, e.g. from the product page. It gets the item with the quantity added only, and decides about an existing item with the same key, e.g. adding the quantity to it. The item is stored by the key of the resolved item:

```php
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\ItemCartInterface;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItemInterface;

interface ItemCartInterface
{
    public function add(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface;
    // ...
}
```

**update**

Returns the item updated by the customer, e.g. the quantity changed on the cart page, or loaded from a storage, resolved:

```php
interface ItemCartInterface
{
    public function update(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface;
    // ...
}
```

**remove**

Returns true if the added item may be removed by the customer, e.g. on the cart page. Otherwise false, with the reason added to the [messages](#cart-messages) of the cart:

```php
interface ItemCartInterface
{
    public function remove(CartInterface $cart, ResolvedItemInterface $item): bool;
    // ...
}
```

### Abstract Item Cart

The `AbstractItemCart` resolves added and updated items the same way with `resolve()`. It refuses to add an item again or to change its quantity if the item in the cart is not [updatable](#resolved-item-interface), e.g. a licence. It refuses to remove an item not [removable](#resolved-item-interface), e.g. a gift. An item added again is merged with the existing item by `merge()`, adding the quantity. Override `add()`, `update()` or `remove()` for items behaving differently.

This item cart resolves products with a color option, a surcharge for the color and a licence which can be added once only:

```php
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\ItemAttribute;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactoryInterface;

class DefaultProductItemCart extends AbstractItemCart
{
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
        protected PriceCalculatorInterface $priceCalculator,
    ) {}

    protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        // e.g. read from your product repository:
        $products = [
            '1' => ['title' => 'Pen', 'price' => '4.50', 'colors' => ['red' => '0.50', 'blue' => '0.00'], 'once' => false, 'shipping' => true],
            '2' => ['title' => 'Licence', 'price' => '290.00', 'colors' => [], 'once' => true, 'shipping' => false],
        ];

        $product = $products[$item->id()] ?? null;

        if ($product === null) {
            $cart->messages()->add(level: 'error', message: 'The product was not found.');
            return null;
        }

        $price = $this->priceFactory->createPrice(gross: $product['price']);
        $attributes = $item->attributes();
        $color = $attributes->get(type: 'option', key: 'color');

        // only the color option, e.g. no inputs or other options from a manipulated form:
        if ($attributes->without(type: 'option', key: 'color')->count() > 0) {
            $cart->messages()->add(level: 'error', message: 'The options of :title are invalid.', parameters: [':title' => $product['title']]);
            return null;
        }

        if ($color !== null) {
            $value = $color->value();

            // the value comes from a form or storage, check its type:
            if (!is_string($value) || !isset($product['colors'][$value])) {
                $cart->messages()->add(
                    level: 'error',
                    message: 'The chosen color of :title is not available.',
                    parameters: [':title' => $product['title']],
                    // optional, depending on your views: with the key of the input,
                    // the add form can show the message at its field:
                    key: 'attributes.option.color',
                );
                return null;
            }

            $surcharge = $this->priceFactory->createPrice(gross: $product['colors'][$value]);

            // named for the views, with the surcharge per piece:
            $color = $color
                ->withName(name: 'Color')
                ->withDisplayValue(displayValue: ucfirst($value))
                ->withPublic()
                ->withPrice(price: $surcharge);

            $attributes = $attributes->with($color);

            // the surcharge added to the price:
            $price = $this->priceCalculator->add($price, $surcharge);
        }

        $resolvedItem = ResolvedItem::fromItem(
            item: $item->withAttributes(attributes: $attributes),
            title: $product['title'],
            price: $price,
            total: $this->priceCalculator->multiply(price: $price, quantity: $item->quantity()),
        );

        // e.g. a licence, added once only. Usually resolved by an item cart of its own,
        // added to the item carts by another key, e.g. 'licence':
        if ($product['once']) {
            $resolvedItem = $resolvedItem
                ->withQuantity(quantity: 1)
                ->withTotal(total: $price)
                ->withUpdatable(updatable: false);
        }

        // e.g. a licence, nothing to ship:
        if (!$product['shipping']) {
            $resolvedItem = $resolvedItem->withShipping(shipping: new Shipping(required: false));
        }

        return $resolvedItem;
    }
}
```

Added to the [item carts](#item-cart-collection) by the key `product-default`:

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemAttributes;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Money\Price\PriceCalculator;

// the $priceFactory from the Basic Usage

$itemCarts = new ItemCarts()->add(
    key: 'product-default',
    itemCart: new DefaultProductItemCart(priceFactory: $priceFactory, priceCalculator: new PriceCalculator()),
);

$productCartFactory = new CartFactory(
    itemFactory: new ItemFactory(itemCarts: $itemCarts),
    itemCarts: $itemCarts,
    modifiers: new Modifiers(),
    priceCalculator: new PriceCalculator(),
    priceFactory: $priceFactory,
);

$cart = $productCartFactory->createCart(id: 'a3f9c2');

$cart = $cart->withAddedItem(item: new Item(
    id: '1',
    cart: 'product-default',
    quantity: 2,
    attributes: new ItemAttributes(new ItemAttribute(type: 'option', key: 'color', value: 'red')),
));

$cart = $cart->withAddedItem(item: new Item(id: '2', cart: 'product-default'));

foreach ($cart->items() as $item) {
    echo $item->title().': '.$item->quantity().' x '.$item->price()->gross()->value().PHP_EOL;

    foreach ($item->attributes()->filterPublic()->all() as $attribute) {
        echo '- '.$attribute->name().': '.$attribute->displayValue().PHP_EOL;
    }
}
// Pen: 2 x 5.00
// - Color: Red
// Licence: 1 x 290.00

// the licence once only:
$cart = $cart->withAddedItem(item: new Item(id: '2', cart: 'product-default'));

var_dump($cart->messages()->first()->message());
// string(31) ":title is already in your cart."

var_dump($cart->total()->gross()->value());
// string(6) "300.00"
```

**merge**

When an item is added that is already in the cart, with the same key, `add()` calls `merge()` with the added item and the existing one. By default, it adds the quantities. Override it to merge differently, e.g. to replace the quantity, to keep a maximum, or to add a new item each time by a storable attribute making its key unique:

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\AbstractItemCart;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Item\ItemInterface;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Item\ResolvedItemInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;

// e.g. tickets, where adding again sets the number of tickets:
class TicketItemCart extends AbstractItemCart
{
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
    ) {}

    protected function resolve(CartInterface $cart, ItemInterface $item): null|ResolvedItemInterface
    {
        $price = $this->priceFactory->createPrice(gross: '25.00');

        return ResolvedItem::fromItem(
            item: $item,
            title: 'Concert ticket',
            price: $price,
            total: new PriceCalculator()->multiply(price: $price, quantity: $item->quantity()),
        );
    }

    protected function merge(ItemInterface $item, null|ResolvedItemInterface $existing): ItemInterface
    {
        // the quantity as added, the existing quantity is replaced.
        // By default, the quantities are added: 2 and then 3 would give 5.
        return $item;
    }
}

$priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');

$ticketItemCarts = new ItemCarts()->add(key: 'ticket', itemCart: new TicketItemCart(priceFactory: $priceFactory));

$ticketCartFactory = new CartFactory(
    itemFactory: new ItemFactory(itemCarts: $ticketItemCarts),
    itemCarts: $ticketItemCarts,
    modifiers: new Modifiers(),
    priceCalculator: new PriceCalculator(),
    priceFactory: $priceFactory,
);

$cart = $ticketCartFactory->createCart(id: 'a3f9c2')
    ->withAddedItem(item: new Item(id: '1', cart: 'ticket', quantity: 2))
    ->withAddedItem(item: new Item(id: '1', cart: 'ticket', quantity: 3));

var_dump($cart->addedItems()->get(key: 'ticket-1')?->quantity());
// int(3)
```

### Item Cart Collection

The `ItemCarts` holds the item carts by their key, implementing the `ItemCartsInterface`. The [Cart Factory](#cart-factory) and the [Item Factory](#item-factory) use it:

```php
use Tobento\Service\Cart\Item\ItemCartsInterface;

$itemCarts = new ItemCarts();

var_dump($itemCarts instanceof ItemCartsInterface);
// bool(true)
```

**add**, **has** and **get**

Add an item cart by its key, and check and return it by its key. The key is stored with each item, e.g. `product-default` or `licence`. Items with a key not added are dropped when the cart is loaded:

```php
$itemCarts->add(key: 'product-default', itemCart: new DefaultProductItemCart(priceFactory: $priceFactory, priceCalculator: new PriceCalculator()));

var_dump($itemCarts->has(key: 'product-default'));
// bool(true)

var_dump($itemCarts->get(key: 'product-default') instanceof ItemCartInterface);
// bool(true)

var_dump($itemCarts->get(key: 'licence'));
// NULL
```

### Cart Item Aware

An object implementing the `CartItemAwareInterface` creates its own [item](#item-interface), e.g. a product with `toCartItem()`. Like this the item cart key and the id are set in one place, never taken from a form:

```php
use Tobento\Service\Cart\Item\CartItemAwareInterface;

class Product implements CartItemAwareInterface
{
    public function __construct(
        protected string $id,
    ) {}

    public function toCartItem(): ItemInterface
    {
        return new Item(id: $this->id, cart: 'product-default');
    }
}

$item = new Product(id: '1')->toCartItem()->withQuantity(quantity: 2);

var_dump($item->key());
// string(17) "product-default-1"
```

## Modifiers

Modifiers change the calculated cart: the items, e.g. a gift added by a promotion, and the totals, e.g. shipping costs, fees, discounts or a rounding. They run when the cart is calculated, never changing what is stored. All items modifiers run first, then all totals modifiers, each in the order added.

All examples below use this closure, creating a cart of 2 pens with the specified modifiers, with the `$priceFactory` and `$itemCarts` from the [Basic Usage](#basic-usage):

```php
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Money\Price\PriceCalculator;

// creates a cart with 2 pens of 4.50 and the specified modifiers:
$createCart = function (ModifierInterface ...$modifiers) use ($priceFactory, $itemCarts): CartInterface {
    $cartFactory = new CartFactory(
        itemFactory: new ItemFactory(itemCarts: $itemCarts),
        itemCarts: $itemCarts,
        modifiers: new Modifiers(...$modifiers),
        priceCalculator: new PriceCalculator(),
        priceFactory: $priceFactory,
    );

    return $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));
};
```

### Items Modifier Interface

An items modifier implements the `ItemsModifierInterface`. It returns the cart with the changed items, using `$cart->items()` and `$cart->withItems()`. The totals are not calculated yet. A modifier may add [messages](#cart-messages) with `$cart->messages()->add()`:

```php
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Money\Price\PriceFactoryInterface;

// adds a free pen from 2 pens:
class FreePen implements ItemsModifierInterface
{
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
    ) {}

    public function modifyItems(CartInterface $cart): CartInterface
    {
        $pen = $cart->items()->get(key: 'product-1');

        if ($pen === null || $pen->quantity() < 2) {
            return $cart;
        }

        $free = $this->priceFactory->createPrice(gross: '0.00');

        $gift = ResolvedItem::fromItem(item: new Item(id: '1', cart: 'product'), title: 'Free pen', price: $free, total: $free)
            ->withKey(key: 'gift-pen')
            ->withUpdatable(updatable: false)
            ->withRemovable(removable: false);

        return $cart->withItems(items: $cart->items()->withItem(item: $gift));
    }
}

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart(new FreePen(priceFactory: $priceFactory));

var_dump(array_keys($cart->items()->all()));
// array(2) {
//   [0]=>
//   string(9) "product-1"
//   [1]=>
//   string(8) "gift-pen"
// }

// the gift is not stored:
var_dump($cart->addedItems()->count());
// int(1)
```

### Totals Modifier Interface

A totals modifier implements the `TotalsModifierInterface`. It returns the cart with the changed [totals](#totals), using `$cart->totals()` and `$cart->withTotals()`. `$cart->total()` is the total so far, so a rounding modifier is added last. A modifier may implement both interfaces:

```php
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Total\Total;

// adds the shipping costs below 50.00:
class ShippingCosts implements TotalsModifierInterface
{
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
    ) {}

    public function modifyTotals(CartInterface $cart): CartInterface
    {
        if ($cart->itemsTotal()->gross()->compare(num: '50') >= 0) {
            return $cart;
        }

        return $cart->withTotals(totals: $cart->totals()->withTotal(
            total: new Total(key: 'shipping', title: 'Shipping', price: $this->priceFactory->createPrice(gross: '7.00')),
        ));
    }
}

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart(new ShippingCosts(priceFactory: $priceFactory));

var_dump($cart->totals()->get(key: 'shipping')?->price()->gross()->value());
// string(4) "7.00"

var_dump($cart->total()->gross()->value());
// string(5) "16.00"
```

### Modifier Collection

The `Modifiers` holds the modifiers in the order added, implementing the `ModifiersInterface`. The [Cart Factory](#cart-factory) gives it to every cart. When the cart is calculated, it calls `modify()`: first all items modifiers, then all totals modifiers. It cannot be called outside the calculation, as the [calculated cart](#changing-the-calculated-cart) can be changed by modifiers only:

```php
use Tobento\Service\Cart\Modifier\ModifiersInterface;

$modifiers = new Modifiers(new ShippingCosts(priceFactory: $priceFactory));

var_dump($modifiers instanceof ModifiersInterface);
// bool(true)
```

**add**, **prepend** and **all**

Add a modifier at the end or at the beginning, and return all modifiers in their order:

```php
$modifiers->add(modifier: new FreePen(priceFactory: $priceFactory));

$modifiers->prepend(modifier: new FreePen(priceFactory: $priceFactory));

var_dump(count($modifiers->all()));
// int(3)
```

### Changing the Calculated Cart

A modifier changes the calculated cart with `withItems()`, `withTotals()`, `withShipping()` and `withPayment()`. Each starts from the state so far, e.g. `$cart->totals()`, as the modifiers before may have changed it. What is stored is never changed. The examples use the [Callable Modifier](#built-in-modifiers).

**withItems**

Sets the items to show, e.g. a gift added as by the `FreePen` of the [Items Modifier Interface](#items-modifier-interface). The added items stay as they are:

```php
use Tobento\Service\Cart\Modifier\CallableModifier;

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart(new CallableModifier(
    items: fn (CartInterface $cart): CartInterface => $cart->withItems(
        items: $cart->items()->withItem(item: $cart->items()->get(key: 'product-1')->withTitle(title: 'Pen, engraved')),
    ),
));

var_dump($cart->items()->get(key: 'product-1')->title());
// string(13) "Pen, engraved"

var_dump($cart->addedItems()->get(key: 'product-1')->title());
// string(3) "Pen"
```

**withTotals**

Sets the totals, e.g. a fee. Add a total to the existing ones with `$cart->totals()->withTotal()`, as new `Totals` replace all of them, e.g. the shipping costs added before:

```php
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Total\Total;

$cart = $createCart(new CallableModifier(
    totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(
        totals: $cart->totals()->withTotal(
            total: new Total(key: 'fee', title: 'Small order fee', price: $priceFactory->createPrice(gross: '2.00')),
        ),
    ),
));

var_dump($cart->totals()->count());
// int(1)

var_dump($cart->total()->gross()->value());
// string(5) "11.00"
```

**withShipping**

Sets the [shipping](#shipping-interface) of the cart, replacing the shipping merged from the items, e.g. a method removed depending on the total. Start from `$cart->shipping()` to keep what the items and the modifiers before allow:

```php
use Tobento\Service\Cart\Modifier\CallableModifier;

$cart = $createCart(new CallableModifier(
    totals: fn (CartInterface $cart): CartInterface => $cart->withShipping(
        shipping: $cart->shipping()->withMethods(methods: $cart->shipping()->methods()->except('courier')),
    ),
));

var_dump($cart->shipping()->methods()->allows(method: 'courier'));
// bool(false)

var_dump($cart->shipping()->methods()->allows(method: 'post'));
// bool(true)
```

**withPayment**

Sets the [payment](#payment-interface) of the cart, merged with the payment of the items, so it can only narrow the methods, e.g. no invoice above a total. Whether a payment is required still follows the total:

```php
use Tobento\Service\Cart\Modifier\CallableModifier;

$cart = $createCart(new CallableModifier(
    totals: fn (CartInterface $cart): CartInterface => $cart->total()->gross()->compare(num: '5.00') > 0
        ? $cart->withPayment(payment: $cart->payment()->withMethods(methods: $cart->payment()->methods()->except('invoice')))
        : $cart,
));

var_dump($cart->payment()->methods()->allows(method: 'invoice'));
// bool(false)

var_dump($cart->payment()->required());
// bool(true)
```

Outside of a modifier they throw a `LogicException`:

```php
use Tobento\Service\Cart\Exception\LogicException;
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\Totals;

try {
    $feeCart = $cart->withTotals(totals: new Totals(
        new Total(key: 'fee', title: 'Small order fee', price: $priceFactory->createPrice(gross: '2.00')),
    ));
} catch (LogicException $e) {
    var_dump($e->getMessage());
    // string(34) "withTotals() is for modifiers only"
}
```

### Built-in Modifiers

**Callable Modifier**

The `CallableModifier` creates a modifier from callables, e.g. for a small rule without its own class. Each callable gets the cart and returns the modified cart:

```php
use Tobento\Service\Cart\Modifier\CallableModifier;

$modifier = new CallableModifier(
    // Runs in the items phase, null for none:
    items: null,
    // Runs in the totals phase, null for none:
    totals: fn (CartInterface $cart): CartInterface => $cart->withTotals(totals: $cart->totals()->withTotal(
        total: new Total(key: 'packaging', title: 'Gift packaging', price: $priceFactory->createPrice(gross: '3.00')),
    )),
);

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
var_dump($createCart($modifier)->total()->gross()->value());
// string(5) "12.00"
```

**Composite Modifier**

The `CompositeModifier` groups modifiers into one, e.g. all shipping rules of a shop. Its items modifiers run at its position in the items phase, its totals modifiers at its position in the totals phase:

```php
use Tobento\Service\Cart\Modifier\CompositeModifier;

$modifier = new CompositeModifier(
    // The modifiers, in the order to apply, any number:
    new FreePen(priceFactory: $priceFactory),
    new ShippingCosts(priceFactory: $priceFactory),
);

var_dump(count($modifier->modifiers()));
// int(2)

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
var_dump($createCart($modifier)->total()->gross()->value());
// string(5) "16.00"
```

**Apply Modifiers If**

The `ApplyModifiersIf` applies its modifiers only if the condition matches, checked in each phase with the cart at that point. The condition is a bool, a callable getting the cart, or a cart data key compared strictly:

```php
use Tobento\Service\Cart\Modifier\ApplyModifiersIf;

// shipping costs only for Swiss addresses:
$modifier = new ApplyModifiersIf(
    // The condition: a bool, a callable getting the cart, or a cart data key compared strictly:
    ['data' => 'address.country', 'equals' => 'CH'],
    // The modifiers to apply, any number:
    new ShippingCosts(priceFactory: $priceFactory),
);

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart($modifier);

var_dump($cart->total()->gross()->value());
// string(4) "9.00"

var_dump($cart->withData(key: 'address.country', value: 'CH')->total()->gross()->value());
// string(5) "16.00"

// the same with a callable:
$modifier = new ApplyModifiersIf(
    fn (CartInterface $cart): bool => $cart->data()->string(key: 'address.country') === 'CH',
    new ShippingCosts(priceFactory: $priceFactory),
);

var_dump($modifier->matches(cart: $cart));
// bool(false)
```

Throws an `InvalidArgumentException` if the condition array is invalid.

**Group Shipping Methods**

The `GroupShippingMethods` groups the items requiring shipping by their allowed methods, each group shipped with its own method, e.g. a sofa by forwarder and cushions by post. Without it, the cart allows only the methods all items have in common. Add it as the last items modifier, as it sets the shipping of the cart from the final items. The shipping methods of the cart are then [Grouped Methods](#grouped-methods):

```php
use Tobento\Service\Cart\Method\GroupedMethodsInterface;
use Tobento\Service\Cart\Modifier\GroupShippingMethods;

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart(new GroupShippingMethods());

var_dump($cart->shipping()->methods() instanceof GroupedMethodsInterface);
// bool(true)
```

Override `group()` for another grouping, e.g. by the methods of your shipping service only:

```php
use Tobento\Service\Cart\Method\MethodsInterface;

class AvailableGroupShippingMethods extends GroupShippingMethods
{
    protected function group(MethodsInterface $methods): string
    {
        // e.g. the methods of your shipping service:
        $available = ['post', 'pickup', 'forwarder'];
        $allowed = array_values(array_intersect($available, $methods->allowed() ?? $available));

        return empty($allowed) ? 'none' : implode('|', $allowed);
    }
}

// the $createCart from the Modifiers intro, a cart with 2 pens allowing all methods:
$cart = $createCart(new AvailableGroupShippingMethods());

var_dump(array_keys($cart->shipping()->methods()->groups()));
// array(1) {
//   [0]=>
//   string(21) "post|pickup|forwarder"
// }
```

**Percentage Fee**

The `PercentageFee` adds a fee as a percentage of the items and the totals, e.g. a payment fee of 2% of the total. It is calculated from the discounted amounts, by default of the items and all totals added before, so the order of the modifiers decides:

```php
use Tobento\Service\Cart\Modifier\PercentageFee;

$modifier = new PercentageFee(
    // The total key:
    key: 'payment_fee',
    // The total title:
    title: 'Payment fee 2%',
    // The percentage:
    percentage: '2',
    // The price factory of the customer:
    priceFactory: $priceFactory,
    // The total keys added to the items for the base, null for all totals added before, [] for the items only:
    totals: null,
    // 'net' or 'gross': the amounts the percentage is calculated of:
    of: 'gross',
    // The tax of the fee, a tax or a tax id, null for none:
    tax: null,
    // If set, the fee is rounded by the currency if it is the cart currency:
    currency: null,
);

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart(new ShippingCosts(priceFactory: $priceFactory), $modifier);

var_dump($cart->totals()->get(key: 'payment_fee')?->price()->gross()->value());
// string(4) "0.32"

// the settings, e.g. to show the percentage next to the payment method:
var_dump($modifier->percentage()->value());
// string(1) "2"
```

Throws an `InvalidArgumentException` if the key is empty, the percentage negative or `of` is invalid.

**Round Total**

The `RoundTotal` rounds the cart total by the rounding step of its currency of the [money service](https://github.com/tobento-ch/service-money), e.g. 9.02 to 9.00, by adding the difference as a total. Add it as the last modifier, as it rounds the total so far. Carts in other currencies are not rounded:

```php
use Tobento\Service\Cart\Modifier\RoundTotal;
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Number\Number;

$modifier = new RoundTotal(
    // The currencies with their rounding steps:
    currencies: new Currencies(new Currency(key: 'CHF', roundingGross: new Number(value: '0.05'))),
    // The price calculator:
    calculator: new PriceCalculator(),
    // The total title:
    title: 'Rounding difference',
    // The total key:
    key: 'rounding',
);

$fee = new PercentageFee(key: 'fee', title: 'Fee', percentage: '0.25', priceFactory: $priceFactory, of: 'gross');

// the $createCart from the Modifiers intro, a cart with 2 pens of 4.50:
$cart = $createCart($fee, $modifier);

var_dump($cart->totals()->get(key: 'fee')?->price()->gross()->value());
// string(6) "0.0225"

var_dump($cart->totals()->get(key: 'rounding')?->price()->gross()->value());
// string(7) "-0.0225"

var_dump($cart->total()->gross()->value());
// string(6) "9.0000"

var_dump($modifier->key());
// string(8) "rounding"
```

## Totals

### Total Interface

A total implements the `TotalInterface`: an amount added by a [modifier](#totals-modifier-interface), e.g. shipping costs, a fee, a voucher or the rounding. The default implementation is the `Total`:

```php
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\TotalInterface;

// the $priceFactory from the Basic Usage

$total = new Total(
    // The key, unique in the cart, e.g. 'shipping' or 'voucher.SPRING10':
    key: 'shipping',
    // The title for display:
    title: 'Shipping to Switzerland',
    // The price, negative for a discount:
    price: $priceFactory->createPrice(gross: '7.00'),
    // The line prices for the tax breakdown, e.g. a voucher split per tax rate,
    // null for the price itself, empty line prices for an amount without tax such as the rounding:
    linePrices: null,
);

var_dump($total instanceof TotalInterface);
// bool(true)
```

Throws an `InvalidArgumentException` if the key is empty.

**key**, **title** and **price**

Return the key, the title and the price:

```php
var_dump($total->key());
// string(8) "shipping"

var_dump($total->title());
// string(23) "Shipping to Switzerland"

var_dump($total->price()->gross()->value());
// string(4) "7.00"
```

**linePrices**

Returns the [line prices](https://github.com/tobento-ch/service-money#line-prices) for the tax breakdown: the price itself if not split, none for an amount without tax:

```php
use Tobento\Service\Money\Price\LinePricesInterface;

var_dump($total->linePrices() instanceof LinePricesInterface);
// bool(true)

var_dump($total->linePrices()->count());
// int(1)
```

### Total Collection

The `Totals` holds the totals of a cart keyed by their key, in the order added, implementing the `TotalsInterface`. The collection is immutable: `withTotal()` and `without()` return a new collection, and the original stays unchanged:

```php
use Tobento\Service\Cart\Total\Total;
use Tobento\Service\Cart\Total\Totals;
use Tobento\Service\Cart\Total\TotalsInterface;

// the $priceFactory from the Basic Usage

$totals = new Totals(
    new Total(key: 'shipping', title: 'Shipping to Switzerland', price: $priceFactory->createPrice(gross: '7.00')),
    new Total(key: 'voucher', title: 'Voucher', price: $priceFactory->createPrice(gross: '-5.00')),
);

var_dump($totals instanceof TotalsInterface);
// bool(true)
```

**withTotal**, **without**, **has** and **get**

Set, remove, check and return a total by its key. `withTotal()` and `without()` return a new collection, and `withTotal()` replaces a total with the same key. `get()` returns the total implementing the [`TotalInterface`](#total-interface), null if none:

```php
use Tobento\Service\Cart\Total\TotalInterface;

// withTotal: a new collection with the shipping total replaced:
$changedTotals = $totals->withTotal(total: new Total(key: 'shipping', title: 'Express shipping', price: $priceFactory->createPrice(gross: '9.00')));

var_dump($changedTotals->get(key: 'shipping')?->price()->gross()->value());
// string(4) "9.00"

// the original is unchanged:
var_dump($totals->get(key: 'shipping')?->price()->gross()->value());
// string(4) "7.00"

// without: a new collection without the voucher:
$shippingTotals = $totals->without(key: 'voucher');

var_dump($shippingTotals->count());
// int(1)

// has:
var_dump($totals->has(key: 'voucher'));
// bool(true)

var_dump($shippingTotals->has(key: 'voucher'));
// bool(false)

// get, null if none:
var_dump($totals->get(key: 'voucher') instanceof TotalInterface);
// bool(true)

var_dump($totals->get(key: 'voucher')?->title());
// string(7) "Voucher"

var_dump($totals->get(key: 'unknown'));
// NULL
```

**all**, **count** and iterating

Return all totals keyed by their key, and the number of totals:

```php
var_dump(array_keys($totals->all()));
// array(2) {
//   [0]=>
//   string(8) "shipping"
//   [1]=>
//   string(7) "voucher"
// }

var_dump($totals->count());
// int(2)

foreach ($totals as $key => $total) {
    echo $key.': '.$total->title().' '.$total->price()->gross()->value().PHP_EOL;
}
// shipping: Shipping to Switzerland 7.00
// voucher: Voucher -5.00
```

**totals** and **linePrices**

`totals()` returns the price of each total keyed by the total key, e.g. to sum them. `linePrices()` returns the [line prices](#total-interface) of all totals for the tax breakdown. A total split per tax rate adds several, and an amount without tax such as the rounding adds none. Both return [line prices](https://github.com/tobento-ch/service-money#line-prices) of the money service:

```php
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceCalculator;

$splitTotals = new Totals(
    new Total(key: 'shipping', title: 'Shipping', price: $priceFactory->createPrice(gross: '7.00')),
    // e.g. a voucher split to three tax rates:
    new Total(
        key: 'voucher',
        title: 'Voucher',
        price: $priceFactory->createPrice(gross: '-5.00'),
        linePrices: new LinePrices(prices: [
            $priceFactory->createPrice(gross: '-2.00'),
            $priceFactory->createPrice(gross: '-2.00'),
            $priceFactory->createPrice(gross: '-1.00'),
        ]),
    ),
    // an amount without tax:
    new Total(key: 'rounding', title: 'Rounding difference', price: $priceFactory->createPrice(gross: '0.05'), linePrices: new LinePrices()),
);

$linePrices = $splitTotals->totals();

var_dump($linePrices instanceof LinePricesInterface);
// bool(true)

var_dump(array_keys($linePrices->all()));
// array(3) {
//   [0]=>
//   string(8) "shipping"
//   [1]=>
//   string(7) "voucher"
//   [2]=>
//   string(8) "rounding"
// }

var_dump(new PriceCalculator()->sum($linePrices)->gross()->value());
// string(4) "2.05"

// shipping 1, voucher 3, rounding 0:
var_dump($splitTotals->linePrices()->count());
// int(4)
```

## Methods

### Methods Interface

The `Methods` holds the method keys allowed, e.g. for [shipping](#shipping) or [payment](#payment), implementing the `MethodsInterface`. Only the keys are here, the methods themselves with their costs are in your shipping or payment service. By default all methods are allowed:

```php
use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;

$methods = new Methods(
    // The allowed method keys, null for all:
    allowed: ['post', 'courier', 'pickup'],
    // The excluded method keys:
    excluded: ['courier'],
);

var_dump($methods instanceof MethodsInterface);
// bool(true)
```

Throws an `InvalidArgumentException` if a method key is empty.

**allowed**, **excluded** and **allows**

Return the allowed method keys, null if all are allowed, the excluded method keys, and whether a method is allowed:

```php
var_dump($methods->allowed());
// array(3) {
//   [0]=>
//   string(4) "post"
//   [1]=>
//   string(7) "courier"
//   [2]=>
//   string(6) "pickup"
// }

var_dump($methods->excluded());
// array(1) {
//   [0]=>
//   string(7) "courier"
// }

var_dump($methods->allows(method: 'post'));
// bool(true)

var_dump($methods->allows(method: 'courier'));
// bool(false)
```

**only** and **except**

Return new methods allowing only the specified methods, or excluding them. `only()` intersects with the methods allowed already, so it never allows more:

```php
var_dump($methods->only('post', 'express')->allowed());
// array(1) {
//   [0]=>
//   string(4) "post"
// }

var_dump($methods->except('pickup')->allows(method: 'pickup'));
// bool(false)
```

**merge**

Returns new methods merged with the specified ones: the allowed methods intersected, the excluded combined. The cart merges the methods of all items like this:

```php
$merged = new Methods(allowed: ['post', 'pickup'])->merge(methods: new Methods(allowed: ['post', 'courier']));

var_dump($merged->allowed());
// array(1) {
//   [0]=>
//   string(4) "post"
// }
```

### Grouped Methods

The `GroupedMethods` holds the method keys allowed per group of items, implementing the `GroupedMethodsInterface` and the [`MethodsInterface`](#methods-interface), e.g. a sofa by forwarder and cushions by post. Each group is shipped on its own, with its own method. The [Group Shipping Methods](#built-in-modifiers) modifier creates them. The methods for all groups, e.g. `except()`, apply to every group:

```php
use Tobento\Service\Cart\Method\GroupedMethods;
use Tobento\Service\Cart\Method\GroupedMethodsInterface;

$groupedMethods = new GroupedMethods()
    ->withItem(group: 'forwarder', itemKey: 'product-1', methods: new Methods(allowed: ['forwarder']))
    ->withItem(group: 'post', itemKey: 'product-2', methods: new Methods(allowed: ['post', 'pickup']));

var_dump($groupedMethods instanceof GroupedMethodsInterface);
// bool(true)

var_dump(array_keys($groupedMethods->groups()));
// array(2) {
//   [0]=>
//   string(9) "forwarder"
//   [1]=>
//   string(4) "post"
// }

var_dump($groupedMethods->itemKeys(group: 'post'));
// array(1) {
//   [0]=>
//   string(9) "product-2"
// }

// allowed in any group:
var_dump($groupedMethods->allows(method: 'pickup'));
// bool(true)

var_dump($groupedMethods->except('pickup')->allows(method: 'pickup'));
// bool(false)

// the methods for all groups:
var_dump($groupedMethods->except('pickup')->methods()->excluded());
// array(1) {
//   [0]=>
//   string(6) "pickup"
// }
```

Throws an `InvalidArgumentException` if the group or the item key is empty.

## Shipping

### Shipping Interface

The `Shipping` holds what an item or the cart allows for shipping, implementing the `ShippingInterface`: whether shipping is required, the allowed [methods](#methods), the weight and the dimensions. The real methods with their costs are in your shipping service. An [item cart](#item-carts) sets it on each item, and the [cart](#cart-interface) merges it from its items.

A modifier [replaces](#changing-the-calculated-cart) the shipping of the cart, it is not merged with the items' shipping again like the [payment](#payment-interface). The reason is the [Group Shipping Methods](#built-in-modifiers) modifier: it allows each group of items its own methods, e.g. a sofa by forwarder and cushions by post. Merged with the items' shipping, the methods would be intersected again, and the groups lost. So a modifier starts from `$cart->shipping()`, which holds what the items and the modifiers before allow:

```php
use Tobento\Service\Cart\Shipping\Shipping;
use Tobento\Service\Cart\Shipping\ShippingInterface;

$shipping = new Shipping(
    // If shipping is required, false e.g. for a licence or a gift card by email:
    required: true,
    // The allowed methods:
    methods: new Methods(allowed: ['post', 'pickup']),
);

var_dump($shipping instanceof ShippingInterface);
// bool(true)
```

**required** and **withRequired**

Return whether shipping is required, so the customer chooses a shipping method and gives a delivery address. Not required e.g. for a licence or a gift card by email, so the checkout can skip the shipping step:

```php
var_dump($shipping->required());
// bool(true)

var_dump($shipping->withRequired(required: false)->required());
// bool(false)
```

**methods**, **withMethods** and **allows**

Return the allowed [methods](#methods-interface), and whether a method is allowed:

```php
var_dump($shipping->methods()->allowed());
// array(2) {
//   [0]=>
//   string(4) "post"
//   [1]=>
//   string(6) "pickup"
// }

var_dump($shipping->allows(method: 'courier'));
// bool(false)

var_dump($shipping->withMethods(methods: new Methods())->allows(method: 'courier'));
// bool(true)
```

**weight**, **withWeight**, **dimensions** and **withDimensions**

Return the [weight](#weight-interface) and the [dimensions](#dimensions-interface), zero if unknown, e.g. for the shipping costs. On an item, they are those of one piece, set by its [item cart](#item-carts), e.g. from the product. The cart does not total them: with [grouped methods](#grouped-methods), e.g. a sofa by forwarder and cushions by post, a total weight would mix the groups. So your shipping methods total the items each of them ships, and decide if they are available, e.g. post not for a piece too long for it:

```php
use Tobento\Service\Cart\Shipping\Dimensions;
use Tobento\Service\Cart\Shipping\Weight;

$shipping = $shipping
    ->withWeight(weight: new Weight(value: '0.25', unit: 'kg'))
    ->withDimensions(dimensions: new Dimensions(length: 20, width: 15, height: 10, unit: 'cm'));

var_dump($shipping->weight()->value()->value());
// string(4) "0.25"

var_dump($shipping->dimensions()->longest()->value());
// string(2) "20"
```

For example, a `post` shipping method of your shipping service totals the weight of the items it ships, each piece weight times the quantity, and finds the items too long for it:

```php
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Item\Items;
use Tobento\Service\Cart\Item\ResolvedItem;
use Tobento\Service\Money\Price\PriceCalculator;

// the items of the cart, the shipping of each piece set by the item cart:
$price = $priceFactory->createPrice(gross: '4.50');

$items = new Items(
    ResolvedItem::fromItem(
        item: new Item(id: '1', cart: 'product', quantity: 2),
        title: 'Pen',
        price: $price,
        total: new PriceCalculator()->multiply(price: $price, quantity: 2),
    )->withShipping(shipping: new Shipping()->withWeight(weight: new Weight(value: '0.25', unit: 'kg'))),
    ResolvedItem::fromItem(
        item: new Item(id: '2', cart: 'product'),
        title: 'Poster',
        price: $price,
        total: $price,
    )->withShipping(shipping: new Shipping()
        ->withWeight(weight: new Weight(value: '0.5', unit: 'kg'))
        ->withDimensions(dimensions: new Dimensions(length: 120, width: 8, height: 8, unit: 'cm'))),
);

// e.g. in the post method of your shipping service, with the items of the cart:
$postWeight = new Weight(value: '0', unit: 'kg');
$tooLongForPost = [];

foreach ($items as $key => $item) {
    if (!$item->shipping()->required() || !$item->shipping()->allows(method: 'post')) {
        continue;
    }

    // e.g. post up to 100 cm:
    if ($item->shipping()->dimensions()->to(unit: 'cm')->longest()->compare(num: '100') > 0) {
        $tooLongForPost[] = $key;
        continue;
    }

    $postWeight = $postWeight->plus(weight: $item->shipping()->weight()->multiply(multiplier: $item->quantity()));
}

var_dump($postWeight->value()->value());
// string(4) "0.50"

var_dump($tooLongForPost);
// array(1) {
//   [0]=>
//   string(9) "product-2"
// }
```

The method then has no price for the cart, or the post method is excluded for those items, e.g. by a [modifier](#modifiers). If no method is left for an item, the checkout cannot be completed, e.g. app-commerce shows "No method is available for the products in your cart". [`orderable()`](#cart-interface) of the cart only checks the items, e.g. their stock, not the shipping. The available methods often depend on the delivery address, which the checkout asks for.

**merge**

Returns the shipping merged with the shipping of another item: required if one is required, with the methods allowed by both. A shipping not required is ignored, e.g. of a licence. The weight and the dimensions are kept as they are:

```php
$merged = $shipping->merge(shipping: new Shipping(methods: new Methods(allowed: ['post'])));

var_dump($merged->methods()->allowed());
// array(1) {
//   [0]=>
//   string(4) "post"
// }

var_dump($shipping->merge(shipping: new Shipping(required: false))->methods()->allowed());
// array(2) {
//   [0]=>
//   string(4) "post"
//   [1]=>
//   string(6) "pickup"
// }
```

### Weight Factory

The `WeightFactory` creates weights implementing the [`WeightInterface`](#weight-interface), e.g. from the stored data of a product:

```php
use Tobento\Service\Cart\Shipping\WeightFactory;
use Tobento\Service\Cart\Shipping\WeightInterface;

$weightFactory = new WeightFactory();

$weight = $weightFactory->createWeight(value: '0.25', unit: 'kg');

var_dump($weight instanceof WeightInterface);
// bool(true)

$weight = $weightFactory->createWeightFromArray(weight: ['value' => '250', 'unit' => 'g']);

var_dump($weight->to(unit: 'kg')->value()->value());
// string(4) "0.25"
```

Throws a `WeightCreateException` if the value is negative or not numeric, or the unit unknown:

```php
use Tobento\Service\Cart\Exception\WeightCreateException;

try {
    $weight = $weightFactory->createWeightFromArray(weight: ['value' => '1', 'unit' => 'stone']);
} catch (WeightCreateException $e) {
    var_dump($e->getMessage());
    // string(60) "Unknown weight unit [stone], units are: mg, g, kg, t, oz, lb"
}
```

Catch it only where values come from outside, e.g. an api or stored data. Values written in your own code need no try/catch: an invalid one is a mistake in the code, which the exception should reveal, so you can fix it.

### Weight Interface

A weight implements the `WeightInterface`: a value with its unit, `mg`, `g`, `kg`, `t`, `oz` or `lb`. The default implementation is the `Weight`, calculating with the numbers of the [money service](https://github.com/tobento-ch/service-money):

```php
$weight = new Weight(value: '0.25', unit: 'kg');

var_dump($weight instanceof WeightInterface);
// bool(true)
```

**value** and **unit**

Return the value as a number implementing the `NumberInterface` of the [money service](https://github.com/tobento-ch/service-money), and the unit:

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump($weight->value() instanceof NumberInterface);
// bool(true)

var_dump($weight->value()->value());
// string(4) "0.25"

var_dump($weight->unit());
// string(2) "kg"
```

**to**

Returns the weight converted to the specified unit:

```php
var_dump($weight->to(unit: 'g')->value()->value());
// string(3) "250"
```

**plus** and **multiply**

Return the sum with another weight, in the unit of this weight, and the weight multiplied, e.g. by the quantity:

```php
var_dump($weight->plus(weight: new Weight(value: '500', unit: 'g'))->value()->value());
// string(4) "0.75"

var_dump($weight->multiply(multiplier: 3)->value()->value());
// string(4) "0.75"
```

**compare** and **isZero**

Return -1, 0 or 1 if the weight is less than, equal to or greater than another weight, and whether it is zero:

```php
var_dump($weight->compare(weight: new Weight(value: '300', unit: 'g')));
// int(-1)

var_dump($weight->isZero());
// bool(false)
```

**toArray**

Returns the weight as array, e.g. to store it:

```php
var_dump($weight->toArray());
// array(2) {
//   ["value"]=>
//   string(4) "0.25"
//   ["unit"]=>
//   string(2) "kg"
// }
```

### Dimensions Factory

The `DimensionsFactory` creates dimensions implementing the [`DimensionsInterface`](#dimensions-interface), e.g. from the stored data of a product:

```php
use Tobento\Service\Cart\Shipping\DimensionsFactory;
use Tobento\Service\Cart\Shipping\DimensionsInterface;

$dimensionsFactory = new DimensionsFactory();

$dimensions = $dimensionsFactory->createDimensions(length: 20, width: 15, height: 10, unit: 'cm');

var_dump($dimensions instanceof DimensionsInterface);
// bool(true)

$dimensions = $dimensionsFactory->createDimensionsFromArray(dimensions: ['length' => '200', 'width' => '150', 'height' => '100', 'unit' => 'mm']);

var_dump($dimensions->to(unit: 'cm')->length()->value());
// string(2) "20"
```

Throws a `DimensionsCreateException` if a side is negative or not numeric, or the unit unknown.

### Dimensions Interface

Dimensions implement the `DimensionsInterface`: the length, width and height of a piece with their unit, `mm`, `cm`, `m`, `in` or `ft`. The default implementation is the `Dimensions`:

```php
$dimensions = new Dimensions(length: 20, width: 15, height: 10, unit: 'cm');

var_dump($dimensions instanceof DimensionsInterface);
// bool(true)
```

**length**, **width**, **height** and **unit**

Return the length, the width and the height as numbers implementing the `NumberInterface` of the [money service](https://github.com/tobento-ch/service-money), and the unit:

```php
use Tobento\Service\Money\Number\NumberInterface;

var_dump($dimensions->length() instanceof NumberInterface);
// bool(true)

var_dump($dimensions->length()->value(), $dimensions->width()->value(), $dimensions->height()->value());
// string(2) "20"
// string(2) "15"
// string(2) "10"

var_dump($dimensions->unit());
// string(2) "cm"
```

**to**

Returns the dimensions converted to the specified unit:

```php
var_dump($dimensions->to(unit: 'mm')->length()->value());
// string(3) "200"
```

**longest**, **girth** and **volume**

Return the longest side, the girth (2 × the two shorter sides) and the volume in the unit cubed, e.g. for parcel size rules:

```php
var_dump($dimensions->longest()->value());
// string(2) "20"

var_dump($dimensions->girth()->value());
// string(2) "50"

var_dump($dimensions->volume()->value());
// string(4) "3000"
```

**isZero** and **toArray**

Return whether all sides are zero, and the dimensions as array, e.g. to store them:

```php
var_dump($dimensions->isZero());
// bool(false)

var_dump($dimensions->toArray());
// array(4) {
//   ["length"]=>
//   string(2) "20"
//   ["width"]=>
//   string(2) "15"
//   ["height"]=>
//   string(2) "10"
//   ["unit"]=>
//   string(2) "cm"
// }
```

## Payment

### Payment Interface

The `Payment` holds what an item or the cart allows for payment, implementing the `PaymentInterface`: whether a payment is required and the allowed [methods](#methods). The real methods are in your payment service. On an item it is set by its [item cart](#item-carts). On the [cart](#cart-interface) it is merged from all items, required if the total is above zero. A modifier's payment is [merged](#changing-the-calculated-cart) with it, so a modifier can only narrow the methods:

```php
use Tobento\Service\Cart\Payment\Payment;
use Tobento\Service\Cart\Payment\PaymentInterface;

$payment = new Payment(
    // If a payment is required:
    required: true,
    // The allowed methods:
    methods: new Methods(excluded: ['invoice']),
);

var_dump($payment instanceof PaymentInterface);
// bool(true)
```

**required**, **withRequired**, **methods**, **withMethods** and **allows**

Return whether a payment is required, so the customer chooses a payment method and pays. On the cart it is not required if the total is zero, e.g. an order paid by a voucher, so the checkout can skip the payment step. Return also the allowed [methods](#methods-interface), and whether a method is allowed:

```php
var_dump($payment->required());
// bool(true)

var_dump($payment->allows(method: 'invoice'));
// bool(false)

var_dump($payment->withMethods(methods: new Methods())->allows(method: 'invoice'));
// bool(true)
```

**merge**

Returns the payment merged with the payment of another item, with the methods allowed by both:

```php
$merged = $payment->merge(payment: new Payment(methods: new Methods(excluded: ['card'])));

var_dump($merged->methods()->excluded());
// array(2) {
//   [0]=>
//   string(7) "invoice"
//   [1]=>
//   string(4) "card"
// }
```

## Fingerprint

A fingerprint implements the `FingerprintInterface`: it returns a hash of the cart, e.g. to check that the cart did not change since the customer saw the order summary. Show the fingerprint in the order form, and compare it with `hash_equals()` before placing the order.

### Content Fingerprint

The `Content` fingerprint hashes the content of the cart as the customer sees it: the added items with their quantities and stored attributes, the calculated item totals, the totals, the total and the cart data, e.g. the chosen methods. It is calculated each time, so a changed price, e.g. in the backend or an ended discount, changes it too. Nothing is stored. The id, the dates and the messages are not part of it:

```php
use Tobento\Service\Cart\Fingerprint\Content;
use Tobento\Service\Cart\Fingerprint\FingerprintInterface;
use Tobento\Service\Cart\Item\Item;

// the $cartFactory from the Basic Usage

$cart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));

$fingerprint = new Content();

var_dump($fingerprint instanceof FingerprintInterface);
// bool(true)

// shown in the order summary:
$shown = $fingerprint->fingerprint(cart: $cart);

var_dump(strlen($shown));
// int(64)

// on placing the order, the cart unchanged:
var_dump(hash_equals($fingerprint->fingerprint(cart: $cart), $shown));
// bool(true)

// the quantity changed in another tab:
$changedCart = $cart->withUpdatedItem(item: $cart->addedItems()->get(key: 'product-1')->withQuantity(quantity: 3));

var_dump(hash_equals($fingerprint->fingerprint(cart: $changedCart), $shown));
// bool(false)
```

### Fingerprint Collection

The `Fingerprints` combines several fingerprints into one, all of them count, e.g. the content and your own fingerprint of the addresses of the checkout. It is usable wherever one fingerprint is expected:

```php
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Fingerprint\Fingerprints;

// e.g. the addresses entered in the checkout:
class AddressFingerprint implements FingerprintInterface
{
    public function __construct(
        protected array $addresses,
    ) {}

    public function fingerprint(CartInterface $cart): string
    {
        return hash('sha256', json_encode($this->addresses));
    }
}

$fingerprint = new Fingerprints(
    new Content(),
    new AddressFingerprint(addresses: ['shipping' => ['postcode' => '1234']]),
);

var_dump(count($fingerprint->fingerprints()));
// int(2)

var_dump(strlen($fingerprint->fingerprint(cart: $cart)));
// int(64)
```

## Console

You may use the following command with the [console service](https://github.com/tobento-ch/service-console). To get started quickly, consider the [App Console](https://github.com/tobento-ch/app-console). Otherwise, install the console service and set up your console yourself.

### Delete Expired Carts Command

Deletes the expired carts of the [storage](#cart-storage) and the expired tokens of the [token storage](#token-storages), if they support it, e.g. the [Repository Storage](#repository-storage) and the [Repository Token Storage](#repository-token-storage). Run it e.g. daily with a [schedule](https://github.com/tobento-ch/service-schedule) or a cron job:

```
php ap cart:purge
```

The command gets the `StorageInterface` and the `TokenStorageInterface` from the container of the console, e.g. as bound in [Setting Up the Cart with a Container](#setting-up-the-cart-with-a-container):

```php
use Tobento\Service\Cart\Console\DeleteExpiredCartsCommand;
use Tobento\Service\Console\Symfony\Console;

// the $container with the storage and the token storage bound:
$console = new Console(name: 'app', container: $container);

$console->addCommand(DeleteExpiredCartsCommand::class);

$executed = $console->execute(command: 'cart:purge');

var_dump($executed->code());
// int(0)
```

## Exceptions

All exceptions of the cart service implement the `CartExceptionInterface`, so you can catch them all at once:

| Exception | Thrown |
|---|---|
| `InvalidArgumentException` | An invalid value, e.g. an empty item id, cart data not storable or an invalid modifier option. |
| `LogicException` | A method used in the wrong place, e.g. `withTotals()` outside of a modifier. |
| `CartCreateException` | The [Cart Factory](#cart-factory) cannot create a cart, e.g. from invalid stored data. Extends the `InvalidArgumentException`. |
| `CartStorageException` | A storage fails, the base of the cart storage exceptions below, e.g. a cart too large for a cookie. |
| `CartNotFoundException` | A storage finds no cart with the id, or its stored data is invalid. |
| `CartExpiredException` | A storage finds the cart, but it expired. |
| `TokenException` | A token storage fails, the base of the token exceptions below. |
| `TokenNotFoundException` | A token storage finds no token with the id. |
| `InvalidTokenException` | A token storage finds an invalid token. |
| `TokenExpiredException` | A token storage finds the token, but it expired. Extends the `InvalidTokenException`. |
| `TokenCreateException` | A token storage cannot create a token. |
| `TokenDeleteException` | A token storage cannot delete a token. |
| `TokenTransportException` | A token transport does not exist in the [Token Transport Collection](#token-transport-collection). |
| `WeightCreateException` | The [Weight Factory](#weight-factory) cannot create a weight. Extends the `InvalidArgumentException`. |
| `DimensionsCreateException` | The [Dimensions Factory](#dimensions-factory) cannot create dimensions. Extends the `InvalidArgumentException`. |

All are in the `Tobento\Service\Cart\Exception` namespace:

```php
use Tobento\Service\Cart\Exception\CartExceptionInterface;
use Tobento\Service\Cart\Exception\TokenExpiredException;
use Tobento\Service\Cart\Exception\InvalidTokenException;

var_dump(new TokenExpiredException() instanceof InvalidTokenException);
// bool(true)

var_dump(new TokenExpiredException() instanceof CartExceptionInterface);
// bool(true)
```

## Learn More

### Setting Up the Cart with a Container

In an app, the parts of the cart are bound in a container once, and the [Cart Middleware](#cart-middleware), the [Current Cart](#current-cart) and your handlers get them autowired. This example uses the [container service](https://github.com/tobento-ch/service-container), any PSR-11 container with autowiring works the same way. The bindings follow their dependencies: the prices first, then the item carts and the modifiers, the factories, the [storage](#cart-storage) and the tokens, and last the current cart, which the middleware gets autowired. To use another storage, bind another one to the `StorageInterface`, nothing else changes:

```php
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tobento\Service\Cart\CartFactory;
use Tobento\Service\Cart\CartFactoryInterface;
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Item\ItemCarts;
use Tobento\Service\Cart\Item\ItemCartsInterface;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Item\ItemFactoryInterface;
use Tobento\Service\Cart\Middleware\Cart as CartMiddleware;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Modifier\ModifiersInterface;
use Tobento\Service\Cart\Storage\SessionStorage;
use Tobento\Service\Cart\Storage\StorageInterface;
use Tobento\Service\Cart\Token\CookieTransport;
use Tobento\Service\Cart\Token\SessionTokenStorage;
use Tobento\Service\Cart\Token\TokenStorageInterface;
use Tobento\Service\Cart\Token\TokenTransportInterface;
use Tobento\Service\Container\Container;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;
use Tobento\Service\Cookie\CookieValuesInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;
use Tobento\Service\Requester\Requester;
use Tobento\Service\Requester\RequesterInterface;
use Tobento\Service\Responser\Responser;
use Tobento\Service\Responser\ResponserInterface;
use Tobento\Service\Session\Session;
use Tobento\Service\Session\SessionInterface;

// the ProductItemCart from the Basic Usage

$container = new Container();

// The session, e.g. started by your session middleware:
$container->set(SessionInterface::class, static function (): SessionInterface {
    $session = new Session(name: 'sess');
    $session->start();
    return $session;
});

// The price factory of the customer, e.g. with the currency and taxes, and the price calculator:
$container->set(PriceFactoryInterface::class, static fn (): PriceFactoryInterface => new PriceFactory(defaultCurrencyKey: 'CHF'));
$container->set(PriceCalculatorInterface::class, PriceCalculator::class);

// The item carts by their key, and the modifiers:
$container->set(ItemCartsInterface::class, static fn (PriceFactoryInterface $priceFactory): ItemCartsInterface => new ItemCarts()
    ->add(key: 'product', itemCart: new ProductItemCart(priceFactory: $priceFactory)));
$container->set(ModifiersInterface::class, static fn (): ModifiersInterface => new Modifiers());

// The factories, autowired from the bindings above:
$container->set(ItemFactoryInterface::class, ItemFactory::class);
$container->set(CartFactoryInterface::class, CartFactory::class);

// The storage, see Cart Storage for the others, the token storage and the token transport:
$container->set(StorageInterface::class, static fn (SessionInterface $session, CartFactoryInterface $cartFactory): StorageInterface => new SessionStorage(
    session: $session,
    cartFactory: $cartFactory,
    // The seconds a cart is kept after its last change, null for as long as the session.
    // For longer, e.g. 30 days, bind the Repository Storage instead:
    lifetime: null,
));
$container->set(TokenStorageInterface::class, static fn (SessionInterface $session): TokenStorageInterface => new SessionTokenStorage(session: $session));
$container->set(TokenTransportInterface::class, static fn (): TokenTransportInterface => new CookieTransport(cookieName: 'cart_token'));

// One current cart, shared by the middleware and your handlers, the middleware is autowired:
$container->set(CurrentCartInterface::class, static fn (StorageInterface $storage, TokenStorageInterface $tokenStorage): CurrentCartInterface => new CurrentCart(
    storage: $storage,
    tokenStorage: $tokenStorage,
    // The seconds a new token is valid, null for no expiry, e.g. as the session token ends with the session:
    tokenLifetime: null,
));

// The responser for the responses, with any PSR-17 factory:
$container->set(ResponserInterface::class, static fn (): ResponserInterface => new Responser(
    responseFactory: new Psr17Factory(),
    streamFactory: new Psr17Factory(),
));

// Your controller gets the current cart autowired, never a storage:
class CartController
{
    public function add(
        RequesterInterface $requester,
        ResponserInterface $responser,
        CurrentCartInterface $currentCart,
        ItemFactoryInterface $itemFactory,
    ): ResponseInterface {
        // the form input, e.g. the quantity '2' as an int:
        $input = $requester->input()->lenientTyped();

        // the item cart key is set here, never taken from the form:
        $item = $itemFactory->createItemFromArray(data: [
            'id' => $input->string(key: 'id'),
            'cart' => 'product',
            'quantity' => $input->int(key: 'quantity', default: 1),
        ]);

        if ($item === null) {
            return $responser->html(html: 'The item could not be added.', code: 422);
        }

        $cart = $currentCart->cart()->withAddedItem(item: $item);

        // also with messages: an item not added leaves the cart unchanged, a notice keeps the change:
        $currentCart->save(cart: $cart);

        // e.g. "The product was not found.", shown with the messages of the page:
        $responser->messages()->push(messages: $cart->messages());

        return $responser->html(html: 'Total: '.$cart->total()->gross()->value());
    }
}

// e.g. your router, calling the controller of the route with its parameters autowired:
$router = new class($container) implements RequestHandlerInterface {
    public function __construct(
        protected Container $container,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // the requester of the current request, e.g. bound by your app:
        $this->container->set(RequesterInterface::class, new Requester(request: $request));

        return $this->container->call(callable: [CartController::class, 'add']);
    }
};

// a request posting the add form, with the cookies set on it by the cookie middleware:
$request = new ServerRequest(method: 'POST', uri: '/cart')
    ->withParsedBody(['id' => '1', 'quantity' => '2'])
    ->withAttribute(CookieValuesInterface::class, new CookieValues(values: []))
    ->withAttribute(CookiesInterface::class, new Cookies(cookieFactory: new CookieFactory()));

$response = $container->get(CartMiddleware::class)->process(request: $request, handler: $router);

echo $response->getBody();
// Total: 9.00
```

How the middleware and the handlers work in a request is shown in [A Cart in a PSR-15 App](#a-cart-in-a-psr-15-app). In a Tobento app, [app-commerce](https://github.com/tobento-ch/app-commerce) does this setup in its `Feature\Cart`: it binds the storage there, and you choose another one by overriding its `configureStorage()`.

### A Cart in a PSR-15 App

How the parts work together in a request:

```text
Request
  -> Cart middleware: the token id from the cookie or header (Token Transport)
    -> Current Cart: the token (Token Storage), then the cart (Cart Storage)
      -> Cart: the items resolved by their Item Carts, then the Modifiers (items, totals)
    -> your handler: reads and changes the cart, $currentCart->save($cart)
  -> Cart middleware: stores the cart, sends the token
Response
```

The cart of the visitor across requests: the [Cart Middleware](#cart-middleware) starts the [current cart](#current-cart-interface) by the token of the request, the handlers change it, and the middleware stores it after the response. This example uses the [Session Storage](#session-storage) and the [Session Token Storage](#session-token-storage), with the token sent by the [Cookie Transport](#cookie-transport). Your app adds the session middleware and the cookie middleware before the cart middleware:

```php
use Nyholm\Psr7\Response;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tobento\Service\Cart\CurrentCart;
use Tobento\Service\Cart\CurrentCartInterface;
use Tobento\Service\Cart\Item\ItemFactory;
use Tobento\Service\Cart\Middleware\Cart;
use Tobento\Service\Cart\Storage\SessionStorage;
use Tobento\Service\Cart\Token\CookieTransport;
use Tobento\Service\Cart\Token\SessionTokenStorage;
use Tobento\Service\Cookie\CookieFactory;
use Tobento\Service\Cookie\Cookies;
use Tobento\Service\Cookie\CookiesInterface;
use Tobento\Service\Cookie\CookieValues;
use Tobento\Service\Cookie\CookieValuesInterface;
use Tobento\Service\Session\Session;

// the $cartFactory and $itemCarts from the Basic Usage

// e.g. started by the session middleware:
$session = new Session(name: 'sess');
$session->start();

// the middleware with a new current cart per request:
$createMiddleware = static fn (): Cart => new Cart(
    currentCart: new CurrentCart(
        storage: new SessionStorage(session: $session, cartFactory: $cartFactory),
        tokenStorage: new SessionTokenStorage(session: $session),
        tokenLifetime: 2592000,
    ),
    tokenTransport: new CookieTransport(cookieName: 'cart_token'),
);

// adds the product of the posted form, e.g. POST /cart with id and quantity:
$addHandler = new class(new ItemFactory(itemCarts: $itemCarts)) implements RequestHandlerInterface {
    public function __construct(
        protected ItemFactory $itemFactory,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $input = $request->getParsedBody();

        // the item cart key is set here, never taken from the form:
        $item = $this->itemFactory->createItemFromArray(data: [
            'id' => is_array($input) ? $input['id'] ?? null : null,
            'cart' => 'product',
            'quantity' => is_array($input) ? $input['quantity'] ?? 1 : 1,
        ]);

        if ($item === null) {
            return new Response(status: 422);
        }

        $currentCart = $request->getAttribute(CurrentCartInterface::class);
        $cart = $currentCart->cart()->withAddedItem(item: $item);

        // e.g. flash the messages, such as "The product was not found.", with the responser service:
        // $responser->messages()->push(messages: $cart->messages());
        // also with messages: an item not added leaves the cart unchanged, a notice keeps the change:
        $currentCart->save(cart: $cart);

        return new Response(status: 303, headers: ['Location' => '/cart']);
    }
};

// shows the cart, e.g. GET /cart:
$showHandler = new class() implements RequestHandlerInterface {
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $cart = $request->getAttribute(CurrentCartInterface::class)->cart();
        $lines = [];

        foreach ($cart->items() as $item) {
            $lines[] = $item->title().': '.$item->quantity().' x '.$item->price()->gross()->value();
        }

        $lines[] = 'Total: '.$cart->total()->gross()->value();

        return new Response(status: 200, body: implode(PHP_EOL, $lines));
    }
};

// the first request: the cookies set on the request by the cookie middleware:
$cookies = new Cookies(cookieFactory: new CookieFactory());

$request = new ServerRequest(method: 'POST', uri: '/cart')
    ->withParsedBody(['id' => '1', 'quantity' => '2'])
    ->withAttribute(CookieValuesInterface::class, new CookieValues(values: []))
    ->withAttribute(CookiesInterface::class, $cookies);

$createMiddleware()->process(request: $request, handler: $addHandler);

$tokenId = $cookies->get(name: 'cart_token')?->value();

// the next request with the token cookie:
$request = new ServerRequest(method: 'GET', uri: '/cart')
    ->withAttribute(CookieValuesInterface::class, new CookieValues(values: ['cart_token' => $tokenId]))
    ->withAttribute(CookiesInterface::class, new Cookies(cookieFactory: new CookieFactory()));

echo $createMiddleware()->process(request: $request, handler: $showHandler)->getBody();
// Pen: 2 x 4.50
// Total: 9.00
```

### Checking the Cart Before Ordering

Before placing an order, check that the cart can be ordered and that it did not change since the customer saw the order summary, e.g. a price changed or an item dropped. The order is then created from the cart with the [order service](https://github.com/tobento-ch/service-order), keeping the items, the totals and their prices as they were, so a later price change does not change the order:

```php
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Fingerprint\Content;
use Tobento\Service\Cart\Item\Item;

// returns where to send the customer: 'cart', 'summary', or 'order' if the order can be placed:
function checkCart(CartInterface $cart, string $shownFingerprint): string
{
    // e.g. empty or an item out of stock: back to the cart page, which shows the reasons at each item
    // and the messages of the cart:
    if (!$cart->orderable()) {
        return 'cart';
    }

    // changed since the order summary, e.g. a price changed or an item dropped: back to the summary:
    if (!hash_equals(new Content()->fingerprint(cart: $cart), $shownFingerprint)) {
        return 'summary';
    }

    // e.g. create the order from $cart->items(), $cart->totals() and $cart->total() with the order service,
    // then delete the cart with $currentCart->delete().
    return 'order';
}

$cart = $cartFactory->createCart(id: 'a3f9c2')->withAddedItem(item: new Item(id: '1', cart: 'product', quantity: 2));
$shownFingerprint = new Content()->fingerprint(cart: $cart);

var_dump(checkCart(cart: $cart, shownFingerprint: $shownFingerprint));
// string(5) "order"

$changedCart = $cart->withUpdatedItem(item: $cart->addedItems()->get(key: 'product-1')->withQuantity(quantity: 3));

var_dump(checkCart(cart: $changedCart, shownFingerprint: $shownFingerprint));
// string(7) "summary"

var_dump(checkCart(cart: $cartFactory->createCart(id: 'b7e1d4'), shownFingerprint: $shownFingerprint));
// string(4) "cart"
```

In app-commerce, the checkout does this on every step: a cart not orderable redirects to the cart page with the messages of the cart.

## Used By

These services and apps use the cart service. They are in development and will be linked once released.

- **Checkout Service:** the checkout steps, completed and stored in the cart data.
- **Order Service:** the orders created from the cart, with the items, the totals and their prices kept.
- **Promotion Service:** promotions as cart modifiers, e.g. discounts, gifts and "2 for 1".
- **Shipping Service:** the shipping methods and their costs, by the shipping of the cart items.
- **App Commerce:** a complete shop using all of them, with product item carts, the checkout and the orders.

# Credits

- [Tobias Strub](https://www.tobento.ch)
- [All Contributors](../../contributors)