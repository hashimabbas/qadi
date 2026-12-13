<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order as one row in a list of them.
 *
 * Deliberately thinner than `OrderResource`: no address, no telephone,
 * no line items. `/orders/track` finds orders from a phone number alone,
 * and a phone number is not hard to come by — the list says only enough
 * for the customer to recognise which of their orders is which. The
 * order's own page is where the rest is, and opening it is a second,
 * deliberate step.
 *
 * @mixin Order
 */
class OrderSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,

            // Formatted here, like money: a date rendered in the browser
            // would use the device's locale and its digits, and Arabic
            // prints Latin digits throughout this shop on purpose.
            'placedOn' => $this->placed_at->translatedFormat('j F Y'),

            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],

            'payment' => [
                'methodLabel' => $this->payment_method->label(),
                'status' => $this->payment_status->value,
                'statusLabel' => $this->payment_status->label(),
            ],

            'total' => Money::payload($this->total),

            // `items_count` when the query asked for it; the list shows
            // how many bottles without naming any of them.
            'itemCount' => (int) ($this->items_count ?? $this->items->count()),
        ];
    }
}
