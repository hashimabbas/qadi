<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\NoteLayer;
use App\Models\FragranceNote;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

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

            'gallery' => $this->getMedia('gallery')
                ->map(fn ($media) => [
                    'thumb' => $media->getUrl('thumb'),
                    'card' => $media->getUrl('card'),
                    'full' => $media->getUrl('full'),
                ])
                ->values()
                ->all(),

            'banner' => $banner === null ? null : $banner->getUrl('full'),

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

    /** @return array<int, array{layer: string, label: string, notes: array<int, string>}> */
    private function pyramidPayload(): array
    {
        return collect($this->pyramid())
            ->map(fn (Collection $notes, string $layer) => [
                'layer' => $layer,
                'label' => NoteLayer::from($layer)->label(),
                'notes' => $notes
                    ->map(fn (FragranceNote $note) => (string) $note->name)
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
                'discountPercentage' => $variant->discountPercentage(),
                'inStock' => $variant->isInStock(),
                'isLowStock' => $variant->isLowStock(),
                'isDefault' => $variant->is($default),
            ])
            ->values()
            ->all();
    }
}
