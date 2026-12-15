<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A country the shop delivers to.
 *
 * This is a closed list on purpose, and not a free-text column: a country
 * has to be named in both languages before it can appear in a select, and
 * a translated name cannot come from a text field staff type into. Adding
 * a third country is this enum plus two `lang/` keys.
 *
 * Egypt is modelled governorate by governorate because the courier prices
 * it that way. Sudan is one row for the whole country — the client's call:
 * the rate is flat and the states are not worth the typing.
 */
enum ShippingCountry: string
{
    case Egypt = 'EG';
    case Sudan = 'SD';

    /** The country's own name, in the customer's language. */
    public function label(): string
    {
        return __('storefront.countries.'.$this->value);
    }

    /** @return array<string, string> value => label, for a Filament select. */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
