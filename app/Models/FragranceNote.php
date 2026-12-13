<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAutoSlug;
use App\Support\MediaUrl;
use Database\Factories\FragranceNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A single raw material — bergamot, oud, Damask rose. Notes are shared
 * across the whole catalogue and placed into a product's pyramid through
 * the `product_notes` pivot, which records which layer they sit in.
 */
class FragranceNote extends Model implements HasMedia
{
    use HasAutoSlug;

    /** @use HasFactory<FragranceNoteFactory> */
    use HasFactory;

    use HasTranslations;
    use InteractsWithMedia;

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

    /* ---------------------------------------------------------------- */
    /* Media */
    /* ---------------------------------------------------------------- */

    public function registerMediaCollections(): void
    {
        // One picture of the raw material itself. Single-file so that
        // re-uploading in the admin replaces the old image instead of
        // silently stacking a second one behind it.
        $this->addMediaCollection('image')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Both square and both unqueued: a note image is small, and the
        // pyramid would otherwise render broken <img> tags on any machine
        // where the queue worker is not running.
        $this->addMediaConversion('thumb')
            ->nonQueued()
            ->fit(Fit::Crop, 240, 240)
            ->format('webp');

        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 640, 640)
            ->format('webp');
    }

    /**
     * What the storefront needs to draw this note, or null when staff have
     * not uploaded a picture yet — the pyramid then falls back to a
     * lettered medallion rather than an empty frame.
     *
     * @return array{thumb: string, card: string}|null
     */
    public function imagePayload(): ?array
    {
        $media = $this->getFirstMedia('image');

        if ($media === null) {
            return null;
        }

        return [
            'thumb' => MediaUrl::for($media, 'thumb'),
            'card' => MediaUrl::for($media, 'card'),
        ];
    }
}
