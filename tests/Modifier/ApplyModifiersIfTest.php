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
use Tobento\Service\Cart\Exception\InvalidArgumentException;
use Tobento\Service\Cart\Modifier\ApplyModifiersIf;
use Tobento\Service\Cart\Modifier\CallableModifier;
use Tobento\Service\Cart\Modifier\CompositeModifier;
use Tobento\Service\Cart\Modifier\ItemsModifierInterface;
use Tobento\Service\Cart\Modifier\TotalsModifierInterface;
use Tobento\Service\Cart\Test\Factory;

class ApplyModifiersIfTest extends TestCase
{
    protected function createCart(): CartInterface
    {
        return Factory::createCartFactory()->createCart(id: 'a3f9c2');
    }

    /**
     * A modifier adding a message per phase, so the cart shows which phases ran.
     */
    protected function createModifier(string $name): CallableModifier
    {
        return new CallableModifier(
            items: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: $name.' items'),
            totals: fn (CartInterface $cart): CartInterface => $cart->withMessage(level: 'info', message: $name.' totals'),
        );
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
        $modifier = new ApplyModifiersIf(true);

        $this->assertInstanceOf(ItemsModifierInterface::class, $modifier);
        $this->assertInstanceOf(TotalsModifierInterface::class, $modifier);
        $this->assertInstanceOf(CompositeModifier::class, $modifier);
    }

    public function testConstructorWithModifiers()
    {
        $modifier = $this->createModifier(name: 'a');
        $otherModifier = $this->createModifier(name: 'b');

        $this->assertSame([$modifier, $otherModifier], new ApplyModifiersIf(true, $modifier, $otherModifier)->modifiers());
    }

    public function testConstructorWithoutModifiers()
    {
        $cart = $this->createCart();
        $modifier = new ApplyModifiersIf(true);

        $this->assertSame([], $modifier->modifiers());
        $this->assertSame($cart, $modifier->modifyItems($cart));
        $this->assertSame($cart, $modifier->modifyTotals($cart));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfConditionIsInvalid()
    {
        $conditions = [
            [],
            ['equals' => 'CH'],
            ['data' => '', 'equals' => 'CH'],
            ['data' => ' ', 'equals' => 'CH'],
            ['data' => 1, 'equals' => 'CH'],
            // near miss, the equals value is missing:
            ['data' => 'address.country'],
        ];

        foreach ($conditions as $condition) {
            try {
                new ApplyModifiersIf($condition);
                $this->fail('No exception thrown for '.json_encode($condition));
            } catch (InvalidArgumentException $e) {
                $this->assertSame(
                    'Condition must be a bool, a callable or an array with a data key and an equals value',
                    $e->getMessage(),
                );
            }
        }
    }

    public function testModifyItemsMethodAppliesModifiersIfMatches()
    {
        $cart = new ApplyModifiersIf(true, $this->createModifier(name: 'a'), $this->createModifier(name: 'b'))
            ->modifyItems($this->createCart());

        // in the order given, the items phase only:
        $this->assertSame(['a items', 'b items'], $this->messages($cart));
    }

    public function testModifyItemsMethodReturnsCartUnchangedIfNotMatches()
    {
        $cart = $this->createCart();

        $this->assertSame($cart, new ApplyModifiersIf(false, $this->createModifier(name: 'a'))->modifyItems($cart));
    }

    public function testModifyTotalsMethodAppliesModifiersIfMatches()
    {
        $cart = new ApplyModifiersIf(true, $this->createModifier(name: 'a'), $this->createModifier(name: 'b'))
            ->modifyTotals($this->createCart());

        // in the order given, the totals phase only:
        $this->assertSame(['a totals', 'b totals'], $this->messages($cart));
    }

    public function testModifyTotalsMethodReturnsCartUnchangedIfNotMatches()
    {
        $cart = $this->createCart();

        $this->assertSame($cart, new ApplyModifiersIf(false, $this->createModifier(name: 'a'))->modifyTotals($cart));
    }

    public function testModifyTotalsMethodChecksConditionWithCartAtThatPoint()
    {
        // the condition is checked in each phase, e.g. a message added in the items phase:
        $modifier = new ApplyModifiersIf(
            fn (CartInterface $cart): bool => $cart->messages()->has(),
            $this->createModifier(name: 'a'),
        );

        $cart = $this->createCart();
        $this->assertSame($cart, $modifier->modifyItems($cart));

        $cart = $cart->withMessage(level: 'info', message: 'added');
        $this->assertSame(['added', 'a totals'], $this->messages($modifier->modifyTotals($cart)));
    }

    public function testMatchesMethodWithBool()
    {
        $cart = $this->createCart();

        $this->assertTrue(new ApplyModifiersIf(true)->matches($cart));
        $this->assertFalse(new ApplyModifiersIf(false)->matches($cart));
    }

    public function testMatchesMethodWithCallable()
    {
        $modifier = new ApplyModifiersIf(fn (CartInterface $cart): bool => $cart->data()->string(key: 'address.country') === 'CH');

        $this->assertTrue($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'CH')));
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'DE')));
        $this->assertFalse($modifier->matches($this->createCart()));
    }

    public function testMatchesMethodWithCallableNotReturningTrue()
    {
        // only true matches, e.g. not a truthy value:
        $modifier = new ApplyModifiersIf(fn (CartInterface $cart): int => 1);

        $this->assertFalse($modifier->matches($this->createCart()));
    }

    public function testMatchesMethodWithDataCondition()
    {
        $modifier = new ApplyModifiersIf(['data' => 'address.country', 'equals' => 'CH']);

        $this->assertTrue($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'CH')));
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'DE')));
        $this->assertFalse($modifier->matches($this->createCart()));
        // near miss, the value is case-sensitive:
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'ch')));
    }

    public function testMatchesMethodWithDataConditionComparesStrictly()
    {
        $modifier = new ApplyModifiersIf(['data' => 'order.count', 'equals' => 1]);

        $this->assertTrue($modifier->matches($this->createCart()->withData(key: 'order.count', value: 1)));
        // near misses, another type:
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'order.count', value: '1')));
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'order.count', value: true)));
    }

    public function testMatchesMethodWithDataConditionEqualsNull()
    {
        // e.g. no country chosen yet:
        $modifier = new ApplyModifiersIf(['data' => 'address.country', 'equals' => null]);

        $this->assertTrue($modifier->matches($this->createCart()));
        $this->assertFalse($modifier->matches($this->createCart()->withData(key: 'address.country', value: 'CH')));
    }
}