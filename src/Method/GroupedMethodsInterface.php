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

/**
 * The method keys allowed per group of items, e.g. a sofa by forwarder and cushions by post.
 * Each group is shipped or handled on its own, with its own method.
 */
interface GroupedMethodsInterface extends MethodsInterface
{
    /**
     * Returns the groups with their allowed methods, e.g. ['forwarder' => Methods, 'post' => Methods].
     *
     * @return array<string, MethodsInterface>
     */
    public function groups(): array;

    /**
     * Returns the keys of the items in the specified group.
     *
     * @param string $group
     * @return array<int, string>
     */
    public function itemKeys(string $group): array;

    /**
     * Returns the methods for all groups, e.g. a method excluded everywhere.
     *
     * @return MethodsInterface
     */
    public function methods(): MethodsInterface;
}