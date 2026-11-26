<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The three tiers of a fragrance pyramid. `position` fixes the display
 * order so the pyramid always reads top -> heart -> base.
 */
enum NoteLayer: string
{
    case Top = 'top';
    case Heart = 'heart';
    case Base = 'base';

    public function label(): string
    {
        return __("catalog.note_layer.{$this->value}");
    }

    public function position(): int
    {
        return match ($this) {
            self::Top => 1,
            self::Heart => 2,
            self::Base => 3,
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
