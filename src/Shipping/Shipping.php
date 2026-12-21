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

use Tobento\Service\Cart\Method\Methods;
use Tobento\Service\Cart\Method\MethodsInterface;

/**
 * The shipping an item or the cart allows: only keys, the real methods are in a shipping service.
 */
class Shipping implements ShippingInterface
{
    /**
     * @var WeightInterface
     */
    protected WeightInterface $weight;

    /**
     * @var DimensionsInterface
     */
    protected DimensionsInterface $dimensions;

    /**
     * Create a new Shipping.
     *
     * @param bool $required False e.g. for a licence or a gift card by email.
     * @param MethodsInterface $methods The allowed methods, default: all.
     */
    public function __construct(
        protected bool $required = true,
        protected MethodsInterface $methods = new Methods(),
    ) {
        $this->weight = new Weight(0, 'kg');
        $this->dimensions = new Dimensions(0, 0, 0, 'cm');
    }

    /**
     * Returns true if shipping is required, false e.g. for a licence or a gift card by email.
     *
     * @return bool
     */
    public function required(): bool
    {
        return $this->required;
    }

    /**
     * Returns a new instance with the specified required state.
     *
     * @param bool $required
     * @return static
     */
    public function withRequired(bool $required): static
    {
        $new = clone $this;
        $new->required = $required;
        return $new;
    }

    /**
     * Returns the allowed methods.
     *
     * @return MethodsInterface
     */
    public function methods(): MethodsInterface
    {
        return $this->methods;
    }

    /**
     * Returns a new instance with the specified methods.
     *
     * @param MethodsInterface $methods
     * @return static
     */
    public function withMethods(MethodsInterface $methods): static
    {
        $new = clone $this;
        $new->methods = $methods;
        return $new;
    }

    /**
     * Returns true if the specified method is allowed, otherwise false.
     *
     * @param string $method Such as 'post'.
     * @return bool
     */
    public function allows(string $method): bool
    {
        return $this->methods()->allows($method);
    }

    /**
     * Returns the weight, zero if unknown.
     *
     * @return WeightInterface
     */
    public function weight(): WeightInterface
    {
        return $this->weight;
    }

    /**
     * Returns a new instance with the specified weight.
     *
     * @param WeightInterface $weight Such as new Weight(0.25, 'kg').
     * @return static
     */
    public function withWeight(WeightInterface $weight): static
    {
        $new = clone $this;
        $new->weight = $weight;
        return $new;
    }

    /**
     * Returns the dimensions, zero if unknown.
     *
     * @return DimensionsInterface
     */
    public function dimensions(): DimensionsInterface
    {
        return $this->dimensions;
    }

    /**
     * Returns a new instance with the specified dimensions.
     *
     * @param DimensionsInterface $dimensions Such as new Dimensions(20, 15, 10, 'cm').
     * @return static
     */
    public function withDimensions(DimensionsInterface $dimensions): static
    {
        $new = clone $this;
        $new->dimensions = $dimensions;
        return $new;
    }

    /**
     * Returns a new instance merged with the specified shipping, e.g. of another item:
     * required if one is, methods merged. A shipping not required is not merged.
     * Weight and dimensions are kept as they are.
     *
     * @param ShippingInterface $shipping
     * @return static
     */
    public function merge(ShippingInterface $shipping): static
    {
        if (!$shipping->required()) {
            return $this;
        }

        $new = clone $this;

        if (!$this->required()) {
            $new->required = true;
            $new->methods = $shipping->methods();
            return $new;
        }

        $new->methods = $this->methods()->merge($shipping->methods());
        return $new;
    }
}