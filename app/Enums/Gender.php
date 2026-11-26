<?php

declare(strict_types=1);

namespace App\Enums;

enum Gender: string
{
    case Men = 'men';
    case Women = 'women';
    case Unisex = 'unisex';

    /** Translation key, resolved per request locale. */
    public function label(): string
    {
        return __("catalog.gender.{$this->value}");
    }

    /** @return array<string, string> value => label, for form selects. */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
