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
 * The method keys allowed, e.g. for shipping or payment: only keys, the real methods are in another service.
 */
class Methods implements MethodsInterface
{
    /**
     * @var null|array<int, string>
     */
    protected null|array $allowed = null;

    /**
     * @var array<int, string>
     */
    protected array $excluded = [];

    /**
     * Create a new Methods.
     *
     * @param null|array<array-key, mixed> $allowed The allowed method keys such as ['post', 'delivery'], null for all.
     * @param array<array-key, mixed> $excluded The excluded method keys such as ['courier'].
     * @throws InvalidArgumentException If a method key is invalid.
     */
    public function __construct(
        null|array $allowed = null,
        array $excluded = [],
    ) {
        $this->allowed = $allowed === null ? null : $this->ensureKeys($allowed);
        $this->excluded = $this->ensureKeys($excluded);
    }

    /**
     * Returns the allowed method keys, null if all are allowed.
     *
     * @return null|array<int, string>
     */
    public function allowed(): null|array
    {
        return $this->allowed;
    }

    /**
     * Returns the excluded method keys.
     *
     * @return array<int, string>
     */
    public function excluded(): array
    {
        return $this->excluded;
    }

    /**
     * Returns a new instance allowing only the specified methods.
     * Already allowed methods are intersected, so it never allows more.
     *
     * @param string ...$methods Such as 'post'.
     * @return static
     * @throws InvalidArgumentException If a method key is empty.
     */
    public function only(string ...$methods): static
    {
        $new = clone $this;
        $new->allowed = $this->intersect($this->allowed, $this->ensureKeys($methods));
        return $new;
    }

    /**
     * Returns a new instance excluding the specified methods.
     *
     * @param string ...$methods Such as 'courier'.
     * @return static
     * @throws InvalidArgumentException If a method key is empty.
     */
    public function except(string ...$methods): static
    {
        $new = clone $this;
        $new->excluded = array_values(array_unique([...$this->excluded, ...$this->ensureKeys($methods)]));
        return $new;
    }

    /**
     * Returns true if the specified method is allowed, otherwise false.
     *
     * @param string $method
     * @return bool
     */
    public function allows(string $method): bool
    {
        if (in_array($method, $this->excluded, true)) {
            return false;
        }

        return $this->allowed === null || in_array($method, $this->allowed, true);
    }

    /**
     * Returns a new instance merged with the specified methods: allowed intersected, excluded combined.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function merge(MethodsInterface $methods): static
    {
        $new = clone $this;
        $new->allowed = $this->intersect($this->allowed, $methods->allowed());
        $new->excluded = array_values(array_unique([...$this->excluded, ...$methods->excluded()]));
        return $new;
    }

    /**
     * Returns the intersected method keys, null meaning all.
     *
     * @param null|array<int, string> $a
     * @param null|array<int, string> $b
     * @return null|array<int, string>
     */
    protected function intersect(null|array $a, null|array $b): null|array
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return array_values(array_intersect($a, $b));
    }

    /**
     * Returns the verified method keys.
     *
     * @param array<array-key, mixed> $keys
     * @return array<int, string>
     * @throws InvalidArgumentException If a key is not a non-empty string.
     */
    protected function ensureKeys(array $keys): array
    {
        $verified = [];

        foreach ($keys as $key) {
            if (!is_string($key) || trim($key) === '') {
                throw new InvalidArgumentException('Method key must be a non-empty string');
            }

            $verified[] = $key;
        }

        return array_values(array_unique($verified));
    }
}