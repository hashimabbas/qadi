<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GovernorateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * An Egyptian governorate and what it costs to deliver there.
 *
 * @property string $code
 * @property-read string $name
 * @property string $shipping_fee
 * @property int $delivery_days_min
 * @property int $delivery_days_max
 * @property bool $is_active
 */
class Governorate extends Model
{
    /** @use HasFactory<GovernorateFactory> */
    use HasFactory;

    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = [
        'code',
        'name',
        'shipping_fee',
        'delivery_days_min',
        'delivery_days_max',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'shipping_fee' => 'decimal:2',
            'delivery_days_min' => 'integer',
            'delivery_days_max' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @param  Builder<Governorate>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }

    /** "2–5 days", for the delivery estimate on the cart. */
    public function deliveryWindow(): string
    {
        return $this->delivery_days_min === $this->delivery_days_max
            ? __('cart.delivery_days', ['days' => $this->delivery_days_min])
            : __('cart.delivery_days_range', [
                'min' => $this->delivery_days_min,
                'max' => $this->delivery_days_max,
            ]);
    }
}
