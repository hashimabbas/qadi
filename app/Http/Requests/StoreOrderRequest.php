<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * What a buyer must give before an order exists.
 *
 * No account is required — see BRIEF.md 17 — so everything the courier
 * needs is typed here and copied onto the order. Phone is required and
 * email is not: an Egyptian order is reached by phone.
 */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'customer_phone' => ['required', 'string', new EgyptianPhone],
            'customer_email' => ['nullable', 'email:rfc', 'max:160'],

            'governorate' => [
                'required', 'string',
                Rule::exists('governorates', 'code')->where('is_active', true),
            ],
            'city' => ['required', 'string', 'max:120'],
            'street' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],

            'payment_method' => ['required', new Enum(PaymentMethod::class)],

            // The shop keeps the buyer's details, so the buyer has to be
            // told and has to agree. See BRIEF.md 17b.
            'accept_terms' => ['accepted'],
        ];
    }

    /**
     * Stores the phone in one shape, whatever shape it was typed in.
     *
     * Without this the same customer is three different customers to a
     * search box: `+20 101 234 5678`, `00201012345678` and `01012345678`.
     */
    protected function passedValidation(): void
    {
        $this->merge([
            'customer_phone' => EgyptianPhone::normalise((string) $this->input('customer_phone')),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'accept_terms.accepted' => __('checkout.errors.accept_terms'),
        ];
    }
}
