<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Gender;
use App\Enums\NoteLayer;
use App\Models\Concerns\HasAutoSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * One fragrance in the house. Price and stock live on its variants, so a
 * product is purely editorial: the name, the story, the pyramid and the
 * imagery.
 *
 * @property string $slug
 * @property-read string $name
 * @property-read string|null $tagline
 * @property-read string|null $description
 * @property-read string|null $story
 * @property-read string|null $seo_title
 * @property-read string|null $seo_description
 * @property int|null $fragrance_family_id
 * @property Gender $gender
 * @property bool $is_active
 * @property bool $is_featured
 * @property int $sort_order
 * @property Carbon|null $published_at
 */
class Product extends Model implements HasMedia
{
    use HasAutoSlug;

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use HasTranslations;
    use InteractsWithMedia;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = [
        'name',
        'tagline',
        'description',
        'story',
        'seo_title',
        'seo_description',
    ];

    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'description',
        'story',
        'fragrance_family_id',
        'gender',
        'is_active',
        'is_featured',
        'sort_order',
        'published_at',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'tagline' => 'array',
            'description' => 'array',
            'story' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'gender' => Gender::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /* ---------------------------------------------------------------- */
    /* Relationships */
    /* ---------------------------------------------------------------- */

    /** @return BelongsTo<FragranceFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(FragranceFamily::class, 'fragrance_family_id');
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    /**
     * The pyramid placements themselves — what the admin edits.
     *
     * @return HasMany<ProductNote, $this>
     */
    public function noteAssignments(): HasMany
    {
        return $this->hasMany(ProductNote::class)->orderBy('sort_order');
    }

    /** @return BelongsToMany<FragranceNote, $this> */
    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(FragranceNote::class, 'product_notes')
            ->withPivot(['layer', 'sort_order'])
            ->orderBy('product_notes.sort_order');
    }

    /**
     * One relation per pyramid tier. Splitting them this way keeps the
     * layer in the query rather than in PHP, so a product page can eager
     * load all three and render the pyramid without touching pivot data.
     *
     * @return BelongsToMany<FragranceNote, $this>
     */
    public function topNotes(): BelongsToMany
    {
        return $this->notesInLayer(NoteLayer::Top);
    }

    /** @return BelongsToMany<FragranceNote, $this> */
    public function heartNotes(): BelongsToMany
    {
        return $this->notesInLayer(NoteLayer::Heart);
    }

    /** @return BelongsToMany<FragranceNote, $this> */
    public function baseNotes(): BelongsToMany
    {
        return $this->notesInLayer(NoteLayer::Base);
    }

    /** @return BelongsToMany<FragranceNote, $this> */
    private function notesInLayer(NoteLayer $layer): BelongsToMany
    {
        return $this->notes()->wherePivot('layer', $layer->value);
    }

    /** @return BelongsToMany<Occasion, $this> */
    public function occasions(): BelongsToMany
    {
        return $this->belongsToMany(Occasion::class);
    }

    /* ---------------------------------------------------------------- */
    /* Scopes */
    /* ---------------------------------------------------------------- */

    /**
     * Everything the storefront is allowed to show: switched on, past its
     * publish date, and actually buyable in at least one size.
     *
     * @param  Builder<Product>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->whereHas('variants', fn (Builder $q) => $q->where('is_active', true));
    }

    /** @param  Builder<Product>  $query */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true)->orderBy('sort_order');
    }

    /* ---------------------------------------------------------------- */
    /* Derived values */
    /* ---------------------------------------------------------------- */

    /**
     * The variant a product page should select on load: the one flagged
     * default, otherwise the cheapest active size.
     */
    public function defaultVariant(): ?ProductVariant
    {
        return $this->variants->firstWhere('is_default', true)
            ?? $this->variants->where('is_active', true)->sortBy('price')->first();
    }

    /** The "from" price shown on catalogue cards. */
    public function lowestPrice(): ?string
    {
        return $this->variants
            ->where('is_active', true)
            ->min('price');
    }

    public function isInStock(): bool
    {
        return $this->variants
            ->where('is_active', true)
            ->contains(fn (ProductVariant $variant) => $variant->isInStock());
    }

    /**
     * The pyramid, ordered top -> heart -> base and with empty tiers
     * dropped, ready to render without further sorting in the view.
     *
     * @return array<string, Collection<int, FragranceNote>>
     */
    public function pyramid(): array
    {
        $tiers = [
            NoteLayer::Top->value => $this->topNotes,
            NoteLayer::Heart->value => $this->heartNotes,
            NoteLayer::Base->value => $this->baseNotes,
        ];

        return array_filter(
            $tiers,
            static fn (Collection $notes): bool => $notes->isNotEmpty(),
        );
    }

    /* ---------------------------------------------------------------- */
    /* Media */
    /* ---------------------------------------------------------------- */

    public function registerMediaCollections(): void
    {
        // Bottle shots. The first is the catalogue thumbnail.
        $this->addMediaCollection('gallery')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);

        // The same bottle inside the presentation box. Optional — a
        // fragrance that is not sold boxed simply has none, and the
        // storefront shows no box option for it either.
        $this->addMediaCollection('box')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);

        // A spare slot: a detail shot, the cap, the box open. Optional.
        $this->addMediaCollection('extra')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);

        // A wide lifestyle image for the product hero.
        $this->addMediaCollection('banner')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Contain, 400, 500)
            ->format('webp');

        $this->addMediaConversion('card')
            ->fit(Fit::Contain, 800, 1000)
            ->format('webp');

        $this->addMediaConversion('full')
            ->fit(Fit::Max, 1600, 2000)
            ->format('webp');
    }
}
