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

namespace Tobento\Service\Cart\Fingerprint;

use Tobento\Service\Cart\CartInterface;

/**
 * Several fingerprints of the cart as one: all count, e.g. the content and the shop's own fingerprint of some
 * item data. Usable wherever one fingerprint is expected.
 */
final class Fingerprints implements FingerprintInterface
{
    /**
     * @var array<int, FingerprintInterface>
     */
    private array $fingerprints;

    /**
     * Create a new Fingerprints.
     *
     * @param FingerprintInterface ...$fingerprints
     */
    public function __construct(
        FingerprintInterface ...$fingerprints,
    ) {
        $this->fingerprints = array_values($fingerprints);
    }

    /**
     * Returns the fingerprints.
     *
     * @return array<int, FingerprintInterface>
     */
    public function fingerprints(): array
    {
        return $this->fingerprints;
    }

    /**
     * Returns the fingerprint of the cart: the hash (sha256) of all fingerprints in their order.
     *
     * @param CartInterface $cart
     * @return string
     */
    public function fingerprint(CartInterface $cart): string
    {
        $fingerprints = [];

        foreach ($this->fingerprints as $fingerprint) {
            $fingerprints[] = $fingerprint->fingerprint($cart);
        }

        return hash('sha256', implode(':', $fingerprints));
    }
}