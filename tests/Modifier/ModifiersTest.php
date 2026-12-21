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
use Tobento\Service\Cart\Item\Item;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\CompositeModifier;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Cart\Modifier\ModifierInterface;
use Tobento\Service\Cart\Modifier\Modifiers;
use Tobento\Service\Cart\Modifier\ModifiersInterface;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;

class ModifiersTest extends TestCase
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

    public function testThatImplementsModifiersInterface()
    {
        $this->assertInstanceOf(ModifiersInterface::class, new Modifiers());
    }

    public function testConstructorWithModifiers()
    {
        $modifier = $this->createModifier(name: 'a');
        $otherModifier = $this->createModifier(name: 'b');

        $this->assertSame([$modifier, $otherModifier], new Modifiers($modifier, $otherModifier)->all());
    }

    public function testDefaultValues()
    {
        $cart = $this->createCart();
        $modifiers = new Modifiers();

        $this->assertSame([], $modifiers->all());
        $this->assertSame($cart, $modifiers->modify($cart));
    }

    public function testAddMethodAddsModifierAtTheEnd()
    {
        $modifier = $this->createModifier(name: 'a');
        $otherModifier = $this->createModifier(name: 'b');
        $modifiers = new Modifiers($modifier);
        $modifiers->add($otherModifier);

        $this->assertSame([$modifier, $otherModifier], $modifiers->all());
    }

    public function testAddMethodReturnsSameInstance()
    {
        // mutable, as the modifiers are set up once, e.g. in the container:
        $modifiers = new Modifiers();

        $this->assertSame($modifiers, $modifiers->add($this->createModifier(name: 'a')));
    }

    public function testAddMethodAddsSameModifierTwice()
    {
        $modifier = $this->createModifier(name: 'a');
        $modifiers = new Modifiers()->add($modifier)->add($modifier);

        $this->assertSame([$modifier, $modifier], $modifiers->all());
    }

    public function testPrependMethodAddsModifierAtTheBeginning()
    {
        $modifier = $this->createModifier(name: 'a');
        $otherModifier = $this->createModifier(name: 'b');
        $modifiers = new Modifiers($modifier);
        $modifiers->prepend($otherModifier);

        $this->assertSame([$otherModifier, $modifier], $modifiers->all());
    }

    public function testPrependMethodReturnsSameInstance()
    {
        $modifiers = new Modifiers();

        $this->assertSame($modifiers, $modifiers->prepend($this->createModifier(name: 'a')));
    }

    public function testModifyMethodRunsAllItemsModifiersFirstThenAllTotalsModifiers()
    {
        $modifiers = new Modifiers(
            $this->createModifier(name: 'a'),
            $this->createTotalsModifier(name: 'b'),
            $this->createItemsModifier(name: 'c'),
            $this->createModifier(name: 'd'),
        );

        $this->assertSame(
            ['a items', 'c items', 'd items', 'a totals', 'b totals', 'd totals'],
            $this->messages($modifiers->modify($this->createCart())),
        );
    }

    public function testModifyMethodWithPrependedModifier()
    {
        $modifiers = new Modifiers($this->createModifier(name: 'a'));
        $modifiers->prepend($this->createModifier(name: 'b'));

        $this->assertSame(
            ['b items', 'a items', 'b totals', 'a totals'],
            $this->messages($modifiers->modify($this->createCart())),
        );
    }

    public function testModifyMethodWithCompositeModifier()
    {
        // the composite runs at its position in each phase:
        $modifiers = new Modifiers(
            $this->createModifier(name: 'a'),
            new CompositeModifier($this->createModifier(name: 'b'), $this->createTotalsModifier(name: 'c')),
            $this->createModifier(name: 'd'),
        );

        $this->assertSame(
            ['a items', 'b items', 'd items', 'a totals', 'b totals', 'c totals', 'd totals'],
            $this->messages($modifiers->modify($this->createCart())),
        );
    }

    public function testModifyMethodSkipsModifierOfNoPhase()
    {
        $cart = $this->createCart();
        $modifiers = new Modifiers(new class() implements ModifierInterface {});

        $this->assertSame($cart, $modifiers->modify($cart));
    }

    public function testModifyMethodIsUsedByCart()
    {
        // the cart calculates with its modifiers, e.g. when reading the messages:
        $cart = Factory::createCartFactory(modifiers: new Modifiers($this->createModifier(name: 'a')))
            ->createCart(id: 'a3f9c2')
            ->withAddedItem(new Item(id: '1', cart: 'product'));

        $this->assertSame(['a items', 'a totals'], $this->messages($cart));
    }

    public function testAllMethod()
    {
        $modifier = $this->createModifier(name: 'a');

        $this->assertSame([$modifier], new Modifiers($modifier)->all());
    }
}