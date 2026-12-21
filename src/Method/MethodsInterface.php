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
 * The method keys allowed, e.g. for shipping or payment: only keys, the real methods are in another service.
 */
interface MethodsInterface
{
    /**
     * Returns the allowed method keys, null if all are allowed.
     *
     * @return null|array<int, string>
     */
    public function allowed(): null|array;

    /**
     * Returns the excluded method keys.
     *
     * @return array<int, string>
     */
    public function excluded(): array;

    /**
     * Returns a new instance allowing only the specified methods.
     * Already allowed methods are intersected, so it never allows more.
     *
     * @param string ...$methods Such as 'post'.
     * @return static
     */
    public function only(string ...$methods): static;

    /**
     * Returns a new instance excluding the specified methods.
     *
     * @param string ...$methods Such as 'courier'.
     * @return static
     */
    public function except(string ...$methods): static;

    /**
     * Returns true if the specified method is allowed, otherwise false.
     *
     * @param string $method
     * @return bool
     */
    public function allows(string $method): bool;

    /**
     * Returns a new instance merged with the specified methods: allowed intersected, excluded combined.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function merge(MethodsInterface $methods): static;
}