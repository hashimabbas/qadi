<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\NoteLayer;
use App\Models\FragranceNote;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\MediaUrl;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Everything a single product page renders.
 *
 * @mixin Product
 */
class ProductDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $banner = $this->getFirstMedia('banner');

        return [
            'slug' => $this->slug,
            'name' => (string) $this->name,
            'tagline' => $this->tagline === null ? null : (string) $this->tagline,
            'description' => $this->description === null ? null : (string) $this->description,
            'story' => $this->story === null ? null : (string) $this->story,

            'family' => $this->family === null ? null : [
                'slug' => $this->family->slug,
                'name' => (string) $this->family->name,
            ],

            'gender' => [
                'value' => $this->gender->value,
                'label' => $this->gender->label(),
            ],

            'occasions' => $this->occasions
                ->map(fn ($occasion) => [
                    'slug' => $occasion->slug,
                    'name' => (string) $occasion->name,
                ])
                ->values()
                ->all(),

            'pyramid' => $this->pyramidPayload(),
            'variants' => $this->variantsPayload(),

            'gallery' => $this->galleryPayload(),

            'banner' => $banner === null ? null : MediaUrl::for($banner, 'full'),

            'seo' => [
                'title' => $this->seo_title === null
                    ? (string) $this->name
                    : (string) $this->seo_title,
                'description' => $this->seo_description === null
                    ? ($this->description === null ? null : (string) $this->description)
                    : (string) $this->seo_description,
            ],
        ];
    }

    /**
     * Every picture of this fragrance, each tagged with what it shows.
     *
     * The tag is what lets the page jump to the box shot when a customer
     * ticks the gift box, instead of leaving them looking at the bare
     * bottle they just stopped buying.
     *
     * @return array<int, array<string, mixed>>
     */
    private function galleryPayload(): array
    {
        $images = $this->getMedia('gallery')
            ->map(fn ($media) => $this->image($media, 'bottle'))
            ->values();

        // Both box slots are optional: plenty of fragrances are sold
        // bare, and a product with neither simply has a shorter gallery.
        foreach (['box', 'extra'] as $collection) {
            $media = $this->getFirstMedia($collection);

            if ($media !== null) {
                $images->push($this->image($media, $collection));
            }
        }

        return $images->all();
    }

    /** @return array<string, string> */
    private function image(Media $media, string $kind): array
    {
        return [
            'kind' => $kind,
            'thumb' => MediaUrl::for($media, 'thumb'),
            'card' => MediaUrl::for($media, 'card'),
            'full' => MediaUrl::for($media, 'full'),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function pyramidPayload(): array
    {
        return collect($this->pyramid())
            ->map(fn (Collection $notes, string $layer) => [
                'layer' => $layer,
                'label' => NoteLayer::from($layer)->label(),
                'notes' => $notes
                    ->map(fn (FragranceNote $note) => [
                        'slug' => $note->slug,
                        'name' => (string) $note->name,

                        // Null for a note nobody has photographed yet. The
                        // pyramid draws a lettered medallion in its place,
                        // so one missing picture does not break the row.
                        'image' => $note->imagePayload(),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function variantsPayload(): array
    {
        $default = $this->defaultVariant();

        return $this->variants
            ->where('is_active', true)
            ->sortBy('size_ml')
            ->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'sizeMl' => $variant->size_ml,
                'sizeLabel' => $variant->sizeLabel(),
                'price' => Money::payload($variant->price),
                'compareAtPrice' => Money::payload($variant->compare_at_price),

                // Null when this size is not sold boxed. The page shows
                // no box option at all in that case — an empty choice is
                // worse than no choice.
                'boxPrice' => Money::payload($variant->box_price),
                'boxSurcharge' => Money::payload($variant->boxSurcharge()),
                'discountPercentage' => $variant->discountPercentage(),
                'inStock' => $variant->isInStock(),
                'isLowStock' => $variant->isLowStock(),
                'isDefault' => $variant->is($default),
            ])
            ->values()
            ->all();
    }
}
