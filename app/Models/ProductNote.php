<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NoteLayer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One note's placement in one fragrance's pyramid.
 *
 * The join carries data of its own — which tier the note sits in and its
 * order within that tier — so it is modelled as a first-class row rather
 * than a bare pivot. That also lets the admin edit placements directly,
 * without Filament having to write through a many-to-many relation.
 */
class ProductNote extends Model
{
    public $timestamps = false;

    protected $table = 'product_notes';

    protected $fillable = ['product_id', 'fragrance_note_id', 'layer', 'sort_order'];

    protected function casts(): array
    {
        return [
            'layer' => NoteLayer::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<FragranceNote, $this> */
    public function note(): BelongsTo
    {
        return $this->belongsTo(FragranceNote::class, 'fragrance_note_id');
    }
}
