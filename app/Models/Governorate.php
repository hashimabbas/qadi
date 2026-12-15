<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ShippingCountry;
use Database\Factories\GovernorateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Somewhere the shop delivers, and what it costs to get there.
 *
 * Two kinds of row, told apart by `country`: an Egyptian governorate,
 * because the courier prices Egypt governorate by governorate, and a
 * whole country at one flat rate — Sudan, so far. The table is still
 * called `governorates`; `DECISIONS.md` 31 says why it was not renamed.
 *
 * @property string $code
 * @property ShippingCountry $country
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
        'country',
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
            'country' => ShippingCountry::class,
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

    /**
     * @param  Builder<Governorate>  $query
     *
     * Ordered by country first so a select can group the options in the
     * order it receives them, without sorting anything in the browser.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)
            ->orderBy('country')
            ->orderBy('sort_order');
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
