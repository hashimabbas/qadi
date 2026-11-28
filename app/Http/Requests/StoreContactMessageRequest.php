<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ContactTopic;
use App\Rules\EgyptianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

/**
 * What somebody must give before the shop will store their message.
 *
 * Phone is required and email is not, which is the same bargain the
 * checkout strikes: the shop answers on WhatsApp, and an Egyptian
 * customer is reached by phone. The cost is that a number from outside
 * Egypt is rejected — the shop ships nowhere else (`DECISIONS.md` 17),
 * so that is a trade the business has already made elsewhere.
 */
class StoreContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', new EgyptianPhone],
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'topic' => ['required', new Enum(ContactTopic::class)],

            // A floor as well as a ceiling: "call me" with no number of
            // its own is a message nobody can act on, and the ceiling
            // keeps a pasted novel out of a text column.
            'message' => ['required', 'string', 'min:10', 'max:2000'],

            // The shop keeps what is typed here, so the sender has to be
            // told and has to agree — the same consent the checkout asks
            // for, pointing at the same two pages.
            'accept_terms' => ['accepted'],
        ];
    }

    /** Stores the phone in one shape, whatever shape it was typed in. */
    protected function passedValidation(): void
    {
        $this->merge([
            'phone' => EgyptianPhone::normalise((string) $this->input('phone')),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'accept_terms.accepted' => __('contact.errors.accept_terms'),
        ];
    }
}
