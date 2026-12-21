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

namespace Tobento\Service\Cart\Test\Modifier;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Cart\CartInterface;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;

class CallableModifierTest extends TestCase
{
    protected function createCart(): CartInterface
    {
        return Factory::createCartFactory()->createCart(id: 'a3f9c2');
    }

    public function testThatImplementsInterfaces()
    {
        $modifier = new CallableModifier();

        $this->assertInstanceOf(ItemsModifierInterface::class, $modifier);
        $this->assertInstanceOf(TotalsModifierInterface::class, $modifier);
    }

    public function testDefaultValues()
    {
        // without callables, the cart stays unchanged in both phases:
        $cart = $this->createCart();
        $modifier = new CallableModifier();

        $this->assertSame($cart, $modifier->modifyItems($cart));
        $this->assertSame($cart, $modifier->modifyTotals($cart));
    }

    public function testModifyItemsMethodCallsItemsCallable()
    {
        $modifier = new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'items'),
        );

        $cart = $modifier->modifyItems($this->createCart());

        $this->assertSame('items', $cart->messages()->first()?->message());
    }

    public function testModifyItemsMethodDoesNotCallTotalsCallable()
    {
        $cart = $this->createCart();
        $modifier = new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'totals'),
        );

        $this->assertSame($cart, $modifier->modifyItems($cart));
    }

    public function testModifyTotalsMethodCallsTotalsCallable()
    {
        $modifier = new CallableModifier(
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'totals'),
        );

        $cart = $modifier->modifyTotals($this->createCart());

        $this->assertSame('totals', $cart->messages()->first()?->message());
    }

    public function testModifyTotalsMethodDoesNotCallItemsCallable()
    {
        $cart = $this->createCart();
        $modifier = new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'items'),
        );

        $this->assertSame($cart, $modifier->modifyTotals($cart));
    }

    public function testModifyMethodsWithBothCallables()
    {
        $modifier = new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'items'),
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: 'totals'),
        );

        $cart = $modifier->modifyTotals($modifier->modifyItems($this->createCart()));
        $messages = [];

        foreach ($cart->messages()->all() as $message) {
            $messages[] = $message->message();
        }

        $this->assertSame(['items', 'totals'], $messages);
    }

    public function testModifyMethodsWithCallableObject()
    {
        // any callable, e.g. an invokable class or a method:
        $callable = new class() {
            public function __invoke(CartInterface $cart): CartInterface
            {
                return $cart->withMessage(level: 'info', message: 'invoked');
            }
        };

        $cart = new CallableModifier(items: $callable)->modifyItems($this->createCart());

        $this->assertSame('invoked', $cart->messages()->first()?->message());
    }
}