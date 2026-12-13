<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\MediaUrl;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * A fragrance as it appears in a catalogue grid.
 *
 * Deliberately lean: no story, no pyramid, no full gallery — only what a
 * card renders, so a page of 24 products stays small over the wire.
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $cheapest = $this->cheapestActiveVariant();
        $thumbnail = $this->getFirstMedia('gallery');

        return [
            'slug' => $this->slug,
            'name' => (string) $this->name,
            'tagline' => $this->tagline === null ? null : (string) $this->tagline,

            'family' => $this->whenLoaded('family', fn () => [
                'slug' => $this->family->slug,
                'name' => (string) $this->family->name,
            ]),

            'gender' => [
                'value' => $this->gender->value,
                'label' => $this->gender->label(),
            ],

            'price' => Money::payload($cheapest?->price),
            'compareAtPrice' => Money::payload($cheapest?->compare_at_price),

            // The boxed price of the same size the card quotes, so the
            // grid can say "or EGP 2,900 boxed" rather than hiding the
            // higher price until the product page.
            'boxPrice' => Money::payload($cheapest?->box_price),
            'discountPercentage' => $cheapest?->discountPercentage(),

            // True when more than one size exists, so the card can say
            // "from EGP 2,400" rather than quoting a single price.
            'hasMultipleSizes' => $this->activeVariants()->count() > 1,
            'sizes' => $this->activeVariants()
                ->pluck('size_ml')
                ->sort()
                ->values()
                ->all(),

            'inStock' => $this->isInStock(),

            'image' => $thumbnail === null ? null : [
                'thumb' => MediaUrl::for($thumbnail, 'thumb'),
                'card' => MediaUrl::for($thumbnail, 'card'),
            ],
        ];
    }

    /** @return Collection<int, ProductVariant> */
    private function activeVariants()
    {
        return $this->variants->where('is_active', true);
    }

    private function cheapestActiveVariant(): ?ProductVariant
    {
        return $this->activeVariants()->sortBy(
            fn (ProductVariant $variant) => (float) $variant->price,
        )->first();
    }
}
