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
use Tobento\Service\Cart\Modifier\CompositeModifier;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;

class CompositeModifierTest extends TestCase
{
    protected function createCart(): CartInterface
    {
        return Factory::createCartFactory()->createCart(id: 'a3f9c2');
    }

    /**
     * A modifier of both phases adding a message per phase.
     */
    protected function createModifier(string $name): CallableModifier
    {
        return new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: $name.' items'),
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: $name.' totals'),
        );
    }

    /**
     * A modifier of the items phase only.
     */
    protected function createItemsModifier(string $name): ItemsModifierInterface
    {
        return new class($name) implements ItemsModifierInterface {
            public function __construct(
                private string $name,
            ) {}

            public function modifyItems(CartInterface $cart): CartInterface
            {
                return $cart->withMessage(level: 'info', message: $this->name.' items');
            }
        };
    }

    /**
     * A modifier of the totals phase only.
     */
    protected function createTotalsModifier(string $name): TotalsModifierInterface
    {
        return new class($name) implements TotalsModifierInterface {
            public function __construct(
                private string $name,
            ) {}

            public function modifyTotals(CartInterface $cart): CartInterface
            {
                return $cart->withMessage(level: 'info', message: $this->name.' totals');
            }
        };
    }

    /**
     * Returns the messages of the cart.
     *
     * @return array<int, string>
     */
    protected function messages(CartInterface $cart): array
    {
        $messages = [];

        foreach ($cart->messages()->all() as $message) {
            $messages[] = $message->message();
        }

        return $messages;
    }

    public function testThatImplementsInterfaces()
    {
        $modifier = new CompositeModifier();

        $this->assertInstanceOf(ItemsModifierInterface::class, $modifier);
        $this->assertInstanceOf(TotalsModifierInterface::class, $modifier);
    }

    public function testConstructorWithModifiers()
    {
        $modifier = $this->createModifier(name: 'a');
        $itemsModifier = $this->createItemsModifier(name: 'b');

        $this->assertSame([$modifier, $itemsModifier], new CompositeModifier($modifier, $itemsModifier)->modifiers());
    }

    public function testConstructorWithNamedModifiers()
    {
        // a list, e.g. spread from an array with keys:
        $modifier = $this->createModifier(name: 'a');
        $composite = new CompositeModifier(...['shipping' => $modifier]);

        $this->assertSame([$modifier], $composite->modifiers());
    }

    public function testDefaultValues()
    {
        $cart = $this->createCart();
        $modifier = new CompositeModifier();

        $this->assertSame([], $modifier->modifiers());
        $this->assertSame($cart, $modifier->modifyItems($cart));
        $this->assertSame($cart, $modifier->modifyTotals($cart));
    }

    public function testModifyItemsMethodRunsItemsModifiersInOrder()
    {
        $modifier = new CompositeModifier(
            $this->createModifier(name: 'a'),
            $this->createTotalsModifier(name: 'b'),
            $this->createItemsModifier(name: 'c'),
        );

        // the totals modifier is skipped:
        $this->assertSame(['a items', 'c items'], $this->messages($modifier->modifyItems($this->createCart())));
    }

    public function testModifyTotalsMethodRunsTotalsModifiersInOrder()
    {
        $modifier = new CompositeModifier(
            $this->createModifier(name: 'a'),
            $this->createItemsModifier(name: 'b'),
            $this->createTotalsModifier(name: 'c'),
        );

        // the items modifier is skipped:
        $this->assertSame(['a totals', 'c totals'], $this->messages($modifier->modifyTotals($this->createCart())));
    }

    public function testModifyMethodsSkipModifierOfNoPhase()
    {
        // a modifier implementing neither phase does nothing:
        $cart = $this->createCart();
        $modifier = new CompositeModifier(new class() implements ModifierInterface {});

        $this->assertSame($cart, $modifier->modifyItems($cart));
        $this->assertSame($cart, $modifier->modifyTotals($cart));
    }

    public function testModifyMethodsWithNestedComposite()
    {
        $modifier = new CompositeModifier(
            $this->createModifier(name: 'a'),
            new CompositeModifier($this->createModifier(name: 'b'), $this->createModifier(name: 'c')),
            $this->createModifier(name: 'd'),
        );

        $cart = $modifier->modifyTotals($modifier->modifyItems($this->createCart()));

        // at its position in each phase:
        $this->assertSame(
            ['a items', 'b items', 'c items', 'd items', 'a totals', 'b totals', 'c totals', 'd totals'],
            $this->messages($cart),
        );
    }

    public function testModifiersMethod()
    {
        $modifier = $this->createModifier(name: 'a');

        $this->assertSame([$modifier], new CompositeModifier($modifier)->modifiers());
    }
}