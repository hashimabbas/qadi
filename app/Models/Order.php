<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A placed order: the record a cart becomes.
 *
 * Every price, name and fee on it is a frozen copy. Nothing here is
 * recomputed from the catalogue, ever — that is the whole point of the
 * table.
 *
 * @property string $number
 * @property string $token
 * @property int|null $user_id
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string $locale
 * @property int $governorate_id
 * @property string $city
 * @property string $street
 * @property string|null $notes
 * @property OrderStatus $status
 * @property PaymentMethod $payment_method
 * @property PaymentStatus $payment_status
 * @property string $subtotal
 * @property string $shipping_fee
 * @property string $total
 * @property string|null $payment_reference
 * @property Carbon|null $payment_reviewed_at
 * @property int|null $payment_reviewed_by
 * @property string|null $payment_note
 * @property Carbon|null $payment_due_at
 * @property Carbon $placed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $delivered_at
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number',
        'token',
        'user_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'locale',
        'governorate_id',
        'city',
        'street',
        'notes',
        'status',
        'payment_method',
        'payment_status',
        'subtotal',
        'shipping_fee',
        'total',
        'payment_reference',
        'payment_reviewed_at',
        'payment_reviewed_by',
        'payment_note',
        'payment_due_at',
        'placed_at',
        'cancelled_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'payment_reviewed_at' => 'datetime',
            'payment_due_at' => 'datetime',
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** The number is in the URL; the token is what proves ownership. */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /* ---------------------------------------------------------------- */
    /* Relationships */
    /* ---------------------------------------------------------------- */

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsTo<Governorate, $this> */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The staff member who accepted or rejected the transfer.
     *
     * @return BelongsTo<User, $this>
     */
    public function paymentReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by');
    }

    /* ---------------------------------------------------------------- */
    /* Scopes */
    /* ---------------------------------------------------------------- */

    /** @param  Builder<Order>  $query */
    public function scopeAwaitingPayment(Builder $query): void
    {
        $query->where('payment_status', PaymentStatus::AwaitingReview)
            ->orderBy('payment_due_at');
    }

    /**
     * Transfers whose hold window has run out.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeExpired(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Cancelled)
            ->whereIn('payment_status', [PaymentStatus::Pending, PaymentStatus::AwaitingReview])
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<=', now());
    }

    /* ---------------------------------------------------------------- */
    /* Derived */
    /* ---------------------------------------------------------------- */

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::Cancelled;
    }

    /** True while a human still has to look at a transfer. */
    public function needsPaymentReview(): bool
    {
        return $this->payment_method->needsReview()
            && in_array($this->payment_status, [PaymentStatus::Pending, PaymentStatus::AwaitingReview], true);
    }

    public function totalQuantity(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * The next free order number.
     *
     * Starts at QD-10001 rather than QD-1 so the first order does not
     * announce itself as the first order.
     */
    public static function nextNumber(): string
    {
        $last = static::query()->orderByDesc('id')->value('id') ?? 0;

        return 'QD-'.(10001 + (int) $last);
    }

    public static function freshToken(): string
    {
        return (string) Str::uuid();
    }
}
