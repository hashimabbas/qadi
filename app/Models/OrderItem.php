<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * One frozen line of an order.
 *
 * The name, size, box choice and price are copies taken at purchase. The
 * variant is still referenced — for stock, and for "order it again" — but
 * nothing on the line is *read* through it: a fragrance deleted next year
 * must not blank out a line on this year's order.
 *
 * @property int $order_id
 * @property int|null $product_variant_id
 * @property-read string $product_name
 * @property string|null $sku
 * @property int $size_ml
 * @property bool $with_box
 * @property int $quantity
 * @property string $unit_price
 * @property string $line_total
 */
class OrderItem extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['product_name'];

    protected $fillable = [
        'order_id',
        'product_variant_id',
        'product_name',
        'sku',
        'size_ml',
        'with_box',
        'quantity',
        'unit_price',
        'line_total',
    ];

    protected function casts(): array
    {
        return [
            'product_name' => 'array',
            'size_ml' => 'integer',
            'with_box' => 'boolean',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function sizeLabel(): string
    {
        return __('catalog.size_ml', ['size' => $this->size_ml]);
    }
}
