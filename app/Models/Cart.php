<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A shopping bag.
 *
 * Totals are computed from today's variant prices, never stored — a bag
 * that sat for a week quotes current prices, and nothing can drift out
 * of step with the catalogue.
 *
 * @property int|null $user_id
 * @property string|null $token
 * @property int|null $governorate_id
 */
class Cart extends Model
{
    protected $fillable = ['user_id', 'token', 'governorate_id', 'last_activity_at'];

    protected function casts(): array
    {
        return ['last_activity_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /* ---------------------------------------------------------------- */
    /* Totals */
    /* ---------------------------------------------------------------- */

    /** Number of bottles in the bag, not number of lines. */
    public function totalQuantity(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /** Goods total, before delivery. */
    public function subtotal(): float
    {
        return $this->items->sum(
            fn (CartItem $item): float => $item->lineTotal(),
        );
    }

    /**
     * What the courier charges for this bag.
     *
     * Zero until a governorate is chosen: the cart shows "calculated at
     * checkout" rather than guessing a rate the customer did not agree to.
     */
    public function shippingFee(): float
    {
        return $this->governorate === null
            ? 0.0
            : (float) $this->governorate->shipping_fee;
    }

    public function total(): float
    {
        return $this->subtotal() + $this->shippingFee();
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    /**
     * Lines whose requested quantity is no longer available.
     *
     * Stock can fall while a bag sits, so this is checked on every view
     * rather than only at checkout.
     *
     * @return Collection<int, CartItem>
     */
    public function unavailableItems()
    {
        return $this->items->filter(
            fn (CartItem $item): bool => ! $item->isFullyAvailable(),
        );
    }
}
