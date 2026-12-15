<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Governorate;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the "where is it going" select, on the cart and at checkout.
 *
 * Both pages built this by hand, in two private methods that had to agree
 * and had no reason to: the cart's shipping total and the checkout's are
 * the same number read from the same row. Adding Sudan would have meant
 * editing both, which is how the header's two buttons became three.
 *
 * `country` and `countryName` travel with every option so the select can
 * group Egypt's governorates apart from whole countries. The rows arrive
 * already sorted by country — see `Governorate::scopeActive()` — so the
 * grouping is a fold, not a sort.
 *
 * @mixin Governorate
 */
class ShippingDestinationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => (string) $this->name,
            'country' => $this->country->value,
            'countryName' => $this->country->label(),
            'fee' => Money::format($this->shipping_fee),
            'deliveryWindow' => $this->deliveryWindow(),
        ];
    }

    /**
     * Every destination the shop currently delivers to, ready for Inertia.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listed(): array
    {
        return self::collection(Governorate::query()->active()->get())->resolve();
    }
}
