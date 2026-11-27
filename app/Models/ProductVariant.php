<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One purchasable bottle of a fragrance: a size with its own SKU, price
 * and stock. Carts and orders always point at a variant, never a product,
 * so the exact item and price a customer chose stay unambiguous.
 */
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'size_ml',
        'price',
        'compare_at_price',
        'box_price',
        'cost',
        'stock_quantity',
        'low_stock_threshold',
        'allow_backorder',
        'is_default',
        'is_active',
        'sort_order',
    ];

    /** `cost` is margin data — never serialise it into an Inertia page. */
    protected $hidden = ['cost'];

    protected function casts(): array
    {
        return [
            'size_ml' => 'integer',
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'box_price' => 'decimal:2',
            'cost' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'allow_backorder' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The client keeps no SKUs and no barcodes — BRIEF.md 9 — so one is
     * made here rather than demanded of them. An order line has to name
     * exactly what was bought, and a warehouse will want one eventually.
     */
    protected static function booted(): void
    {
        static::saving(function (ProductVariant $variant): void {
            if (filled($variant->sku)) {
                return;
            }

            // The relation is only loaded when the variant was built
            // through it; otherwise the slug is fetched by key.
            $slug = $variant->relationLoaded('product')
                ? $variant->product->slug
                : Product::query()->whereKey($variant->product_id)->value('slug') ?? 'item';

            $variant->sku = strtoupper('QD-'.$slug.'-'.$variant->size_ml);
        });
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @param  Builder<ProductVariant>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isInStock(): bool
    {
        return $this->allow_backorder || $this->stock_quantity > 0;
    }

    public function isLowStock(): bool
    {
        return ! $this->allow_backorder
            && $this->stock_quantity > 0
            && $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isOnSale(): bool
    {
        return $this->compare_at_price !== null
            && (float) $this->compare_at_price > (float) $this->price;
    }

    /** Whole-percent discount, for the "-20%" badge. Null when not on sale. */
    public function discountPercentage(): ?int
    {
        if (! $this->isOnSale()) {
            return null;
        }

        $was = (float) $this->compare_at_price;

        return (int) round((($was - (float) $this->price) / $was) * 100);
    }

    /** True when this size can be bought inside the presentation box. */
    public function hasBox(): bool
    {
        return $this->box_price !== null;
    }

    /**
     * What one bottle costs, boxed or bare.
     *
     * Asking for the box when this size has none falls back to the bare
     * price rather than throwing: a caller that got here with a stale
     * choice should be charged correctly, and `CartService` is the place
     * that refuses the sale.
     */
    public function priceFor(bool $withBox): string
    {
        return $withBox && $this->hasBox()
            ? (string) $this->box_price
            : (string) $this->price;
    }

    /** How much the box adds, for the "+ EGP 300" hint. Null when there is none. */
    public function boxSurcharge(): ?float
    {
        return $this->hasBox()
            ? (float) $this->box_price - (float) $this->price
            : null;
    }

    /** A human label for selectors: "100 ml". */
    public function sizeLabel(): string
    {
        return __('catalog.size_ml', ['size' => $this->size_ml]);
    }
}
