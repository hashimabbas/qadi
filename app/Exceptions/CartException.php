<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A cart change the shop cannot honour — out of stock, a withdrawn
 * product, a quantity above what is on the shelf.
 *
 * Carries a translated message meant to be shown to the customer.
 */
class CartException extends RuntimeException
{
    public static function outOfStock(string $product): self
    {
        return new self(__('cart.errors.out_of_stock', ['product' => $product]));
    }

    public static function unavailable(): self
    {
        return new self(__('cart.errors.unavailable'));
    }

    public static function notEnoughStock(string $product, int $available): self
    {
        return new self(__('cart.errors.not_enough_stock', [
            'product' => $product,
            'available' => $available,
        ]));
    }
}
