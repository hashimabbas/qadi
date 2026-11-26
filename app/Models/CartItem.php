<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One size of one fragrance in a bag, with how many of it.
 *
 * @property int $cart_id
 * @property int $product_variant_id
 * @property int $quantity
 */
class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_variant_id', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function lineTotal(): float
    {
        return (float) $this->variant->price * $this->quantity;
    }

    /** True when the shop can actually supply this many. */
    public function isFullyAvailable(): bool
    {
        $variant = $this->variant;

        if (! $variant->is_active || ! $variant->product->is_active) {
            return false;
        }

        return $variant->allow_backorder
            || $variant->stock_quantity >= $this->quantity;
    }

    /**
     * The largest quantity that can be supplied right now.
     *
     * Null when the shop will take an order regardless (backorder), so
     * the caller knows there is no ceiling to clamp to.
     */
    public function availableQuantity(): ?int
    {
        return $this->variant->allow_backorder
            ? null
            : max(0, $this->variant->stock_quantity);
    }
}
