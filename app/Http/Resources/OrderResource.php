<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A placed order as its confirmation page renders it.
 *
 * Everything here is read off the order's own frozen columns. Nothing is
 * looked up in the catalogue — a price edited tomorrow must not change
 * what this page says today.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'number' => $this->number,
            'placedAt' => $this->placed_at->toIso8601String(),

            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
            ],

            'payment' => [
                'method' => $this->payment_method->value,
                'methodLabel' => $this->payment_method->label(),
                'status' => $this->payment_status->value,
                'statusLabel' => $this->payment_status->label(),
                'dueAt' => $this->payment_due_at?->toIso8601String(),
                'reference' => $this->payment_reference,
            ],

            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->customer_phone,
                'email' => $this->customer_email,
            ],

            'delivery' => [
                'governorate' => (string) $this->governorate->name,
                'city' => $this->city,
                'street' => $this->street,
                'notes' => $this->notes,
                'window' => $this->governorate->deliveryWindow(),
            ],

            'items' => $this->items
                ->map(fn (OrderItem $item) => [
                    'name' => (string) $item->product_name,
                    'sizeLabel' => $item->sizeLabel(),
                    'withBox' => $item->with_box,
                    'boxLabel' => $item->with_box ? __('catalog.with_box') : null,
                    'quantity' => $item->quantity,
                    'unitPrice' => Money::payload($item->unit_price),
                    'lineTotal' => Money::payload($item->line_total),
                ])
                ->values()
                ->all(),

            'totals' => [
                'subtotal' => Money::payload($this->subtotal),
                'shipping' => Money::payload($this->shipping_fee),
                'total' => Money::payload($this->total),
            ],

            // Only a bank transfer needs the bank's details and the
            // WhatsApp button; a cash order would just be noise.
            'transfer' => $this->when(
                $this->payment_method === PaymentMethod::BankTransfer,
                fn (): array => $this->transferPayload(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function transferPayload(): array
    {
        $number = Settings::whatsappNumber();

        $message = __('orders.whatsapp_message', [
            'number' => $this->number,
            'total' => Money::format($this->total),
        ]);

        return [
            'bank' => [
                'name' => Settings::string('bank_name'),
                'accountName' => Settings::string('bank_account_name'),
                'accountNumber' => Settings::string('bank_account_number'),
                'iban' => Settings::string('bank_iban'),
            ],

            // `wa.me` takes digits with no plus and no spaces, and cannot
            // carry a file — the buyer attaches the picture themselves.
            // Null when the client has not given a number yet, and the
            // page then shows the bank details without a button.
            'whatsappUrl' => $number === ''
                ? null
                : 'https://wa.me/'.$number.'?text='.rawurlencode($message),

            'message' => $message,
        ];
    }
}
