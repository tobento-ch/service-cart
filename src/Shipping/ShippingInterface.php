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

namespace Tobento\Service\Cart\Shipping;

use Tobento\Service\Cart\Method\MethodsInterface;

/**
 * The shipping an item or the cart allows: only keys, the real methods are in a shipping service.
 */
interface ShippingInterface
{
    /**
     * Returns true if shipping is required, false e.g. for a licence or a gift card by email.
     *
     * @return bool
     */
    public function required(): bool;

    /**
     * Returns a new instance with the specified required state.
     *
     * @param bool $required
     * @return static
     */
    public function withRequired(bool $required): static;

    /**
     * Returns the allowed methods.
     *
     * @return MethodsInterface
     */
    public function methods(): MethodsInterface;

    /**
     * Returns a new instance with the specified methods.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function withMethods(MethodsInterface $methods): static;

    /**
     * Returns true if the specified method is allowed, otherwise false.
     *
     * @param string $method Such as 'post'.
     * @return bool
     */
    public function allows(string $method): bool;

    /**
     * Returns the weight, zero if unknown.
     *
     * @return WeightInterface
     */
    public function weight(): WeightInterface;

    /**
     * Returns a new instance with the specified weight.
     *
     * @param WeightInterface $weight
     * @return static
     */
    public function withWeight(WeightInterface $weight): static;

    /**
     * Returns the dimensions, zero if unknown.
     *
     * @return DimensionsInterface
     */
    public function dimensions(): DimensionsInterface;

    /**
     * Returns a new instance with the specified dimensions.
     *
     * @param DimensionsInterface $dimensions
     * @return static
     */
    public function withDimensions(DimensionsInterface $dimensions): static;

    /**
     * Returns a new instance merged with the specified shipping, e.g. of another item:
     * required if one is, methods merged. A shipping not required is not merged.
     * Weight and dimensions are kept as they are.
     *
     * @param ShippingInterface $shipping
     * @return static
     */
    public function merge(ShippingInterface $shipping): static;
}