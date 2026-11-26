<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\FragranceNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

/**
 * A single raw material — bergamot, oud, Damask rose. Notes are shared
 * across the whole catalogue and placed into a product's pyramid through
 * the `product_notes` pivot, which records which layer they sit in.
 */
class FragranceNote extends Model
{
    use HasAutoSlug;

    /** @use HasFactory<FragranceNoteFactory> */
    use HasFactory;

    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    protected $fillable = ['slug', 'name'];

    protected function casts(): array
    {
        return ['name' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_notes')
            ->withPivot(['layer', 'sort_order']);
    }
}
