<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use Database\Factories\FragranceFamilyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * An olfactory family — Oriental, Woody, Floral, and so on. The primary
 * axis customers filter the catalogue by.
 */
class FragranceFamily extends Model
{
    use HasAutoSlug;

    /** @use HasFactory<FragranceFamilyFactory> */
    use HasFactory;

    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name', 'description'];

    protected $fillable = ['slug', 'name', 'description', 'sort_order'];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
