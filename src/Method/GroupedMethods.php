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

namespace Tobento\Service\Cart\Method;

use Tobento\Service\Cart\Exception\InvalidArgumentException;

/**
 * The method keys allowed per group of items, e.g. a sofa by forwarder and cushions by post.
 *
 * The methods for all groups (only(), except(), merge() with plain methods) apply to every group,
 * also to groups added later.
 */
class GroupedMethods implements GroupedMethodsInterface
{
    /**
     * @var array<string, MethodsInterface> The methods per group, without the methods for all groups.
     */
    protected array $groups = [];

    /**
     * @var array<string, array<int, string>> The item keys per group.
     */
    protected array $itemKeys = [];

    /**
     * Create a new GroupedMethods.
     *
     * @param MethodsInterface $methods The methods for all groups, e.g. a method excluded everywhere.
     */
    public function __construct(
        protected MethodsInterface $methods = new Methods(),
    ) {}

    /**
     * Returns a new instance with the specified item added to the group, the group created if not exists.
     * The methods are merged with the group's methods.
     *
     * @param string $group Such as 'post'.
     * @param string $itemKey
     * @param MethodsInterface $methods The methods the item allows.
     * @return static
     * @throws InvalidArgumentException If the group or the item key is empty.
     */
    public function withItem(string $group, string $itemKey, MethodsInterface $methods): static
    {
        if (trim($group) === '' || trim($itemKey) === '') {
            throw new InvalidArgumentException('Group and item key must not be empty');
        }

        $new = clone $this;
        $new->groups[$group] = isset($this->groups[$group]) ? $this->groups[$group]->merge($methods) : $methods;

        if (!in_array($itemKey, $new->itemKeys[$group] ?? [], true)) {
            $new->itemKeys[$group][] = $itemKey;
        }

        return $new;
    }

    /**
     * Returns the groups with their allowed methods, e.g. ['forwarder' => Methods, 'post' => Methods].
     *
     * @return array<string, MethodsInterface>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->groups as $group => $methods) {
            $groups[$group] = $methods->merge($this->methods());
        }

        return $groups;
    }

    /**
     * Returns the keys of the items in the specified group.
     *
     * @param string $group
     * @return array<int, string>
     */
    public function itemKeys(string $group): array
    {
        return $this->itemKeys[$group] ?? [];
    }

    /**
     * Returns the methods for all groups, e.g. a method excluded everywhere.
     *
     * @return MethodsInterface
     */
    public function methods(): MethodsInterface
    {
        return $this->methods;
    }

    /**
     * Returns the method keys allowed in any group, null if a group allows all.
     *
     * @return null|array<int, string>
     */
    public function allowed(): null|array
    {
        if (empty($this->groups)) {
            return $this->methods()->allowed();
        }

        $allowed = [];

        foreach ($this->groups() as $methods) {
            $groupAllowed = $methods->allowed();

            if ($groupAllowed === null) {
                return null;
            }

            $allowed = [...$allowed, ...$groupAllowed];
        }

        return array_values(array_unique($allowed));
    }

    /**
     * Returns the method keys excluded in all groups.
     *
     * @return array<int, string>
     */
    public function excluded(): array
    {
        return $this->methods()->excluded();
    }

    /**
     * Returns a new instance allowing only the specified methods in all groups.
     *
     * @param string ...$methods Such as 'post'.
     * @return static
     */
    public function only(string ...$methods): static
    {
        $new = clone $this;
        $new->methods = $this->methods()->only(...$methods);
        return $new;
    }

    /**
     * Returns a new instance excluding the specified methods in all groups.
     *
     * @param string ...$methods Such as 'courier'.
     * @return static
     */
    public function except(string ...$methods): static
    {
        $new = clone $this;
        $new->methods = $this->methods()->except(...$methods);
        return $new;
    }

    /**
     * Returns true if the specified method is allowed in any group, otherwise false.
     *
     * @param string $method
     * @return bool
     */
    public function allows(string $method): bool
    {
        if (empty($this->groups)) {
            return $this->methods()->allows($method);
        }

        foreach ($this->groups() as $methods) {
            if ($methods->allows($method)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns a new instance merged with the specified methods: grouped methods merged per group
     * with their items and their methods for all groups applied to all groups, plain methods applied to all groups.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function merge(MethodsInterface $methods): static
    {
        if (!$methods instanceof GroupedMethodsInterface) {
            $new = clone $this;
            $new->methods = $this->methods()->merge($methods);
            return $new;
        }

        $new = clone $this;

        // the methods for all groups of the other apply to all groups, e.g. a method excluded everywhere:
        $new->methods = $this->methods()->merge($methods->methods());

        foreach ($methods->groups() as $group => $groupMethods) {
            foreach ($methods->itemKeys($group) as $itemKey) {
                $new = $new->withItem($group, $itemKey, $groupMethods);
            }
        }

        return $new;
    }
}