<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartService;
use App\Support\MediaUrl;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The bag as the cart page renders it.
 *
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->items
                ->map(fn (CartItem $item) => $this->line($item))
                ->values()
                ->all(),

            'totalQuantity' => $this->totalQuantity(),
            'isEmpty' => $this->isEmpty(),

            'governorate' => $this->governorate === null ? null : [
                'code' => $this->governorate->code,
                'name' => (string) $this->governorate->name,
                'deliveryWindow' => $this->governorate->deliveryWindow(),
            ],

            'totals' => [
                'subtotal' => Money::payload($this->subtotal()),
                // Null, not zero: "not chosen yet" and "free" must read
                // differently on the page.
                'shipping' => $this->governorate === null
                    ? null
                    : Money::payload($this->shippingFee()),
                'total' => Money::payload($this->total()),
            ],

            'maxPerLine' => CartService::MAX_PER_LINE,
        ];
    }

    /** @return array<string, mixed> */
    private function line(CartItem $item): array
    {
        $variant = $item->variant;
        $product = $variant->product;
        $image = $product->getFirstMedia('gallery');

        return [
            'id' => $item->id,
            'quantity' => $item->quantity,
            'withBox' => $item->with_box,
            // Translated server-side like `sizeLabel`, so the bag reads
            // in the customer's language without the page owning copy
            // that belongs to the catalogue.
            'boxLabel' => $item->with_box ? __('catalog.with_box') : null,

            'product' => [
                'slug' => $product->slug,
                'name' => (string) $product->name,
                'image' => $image === null ? null : MediaUrl::for($image, 'thumb'),
            ],

            'variant' => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'sizeLabel' => $variant->sizeLabel(),
                // What this line is actually charged per bottle — the
                // boxed price when boxed. The bare price is kept beside
                // it so the bag can show what the box added.
                'price' => Money::payload($item->unitPrice()),
                'basePrice' => Money::payload($variant->price),
            ],

            'lineTotal' => Money::payload($item->lineTotal()),

            'availableQuantity' => $item->availableQuantity(),
            'isFullyAvailable' => $item->isFullyAvailable(),
        ];
    }
}
