<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Http\Middleware\SetLocale;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Builders for the bilingual fields the catalogue is made of.
 *
 * Translatable attributes are stored by spatie/laravel-translatable as a
 * JSON object keyed by locale, and the model casts them to an array — so a
 * field bound to the state path `name.ar` reads and writes exactly that
 * one locale, with no plugin in between. (Filament's own translatable
 * plugin has no release for v5 at the time of writing.)
 *
 * Each helper returns a Tabs component holding one tab per locale, so a
 * form reads as "Name [English | Arabic]" rather than two loose fields.
 */
class Translated
{
    /** Locale code => tab label. English first: it is what the root serves. */
    public const LOCALES = [
        'en' => 'English',
        'ar' => 'العربية',
    ];

    /**
     * A single-line translated field, e.g. a product name.
     *
     * `$required` applies to English only by default: English is what the
     * site's root serves, so a fragrance with no English name would render
     * blank on the main storefront. Arabic may be filled in after.
     */
    public static function text(
        string $name,
        string $label,
        bool $required = false,
        int $maxLength = 255,
    ): Tabs {
        return self::tabs(
            $name,
            $label,
            fn (string $locale) => TextInput::make("{$name}.{$locale}")
                ->label($label)
                ->maxLength($maxLength)
                ->required($required && $locale === SetLocale::DEFAULT),
        );
    }

    /** A short translated paragraph, e.g. a tagline or meta description. */
    public static function textarea(
        string $name,
        string $label,
        int $rows = 3,
        int $maxLength = 1000,
    ): Tabs {
        return self::tabs(
            $name,
            $label,
            fn (string $locale) => Textarea::make("{$name}.{$locale}")
                ->label($label)
                ->rows($rows)
                ->maxLength($maxLength),
        );
    }

    /** Long-form translated copy, e.g. a product's story. */
    public static function richText(string $name, string $label): Tabs
    {
        return self::tabs(
            $name,
            $label,
            fn (string $locale) => RichEditor::make("{$name}.{$locale}")
                ->label($label)
                ->toolbarButtons([
                    'bold', 'italic', 'link', 'bulletList', 'orderedList',
                    'h3', 'blockquote', 'undo', 'redo',
                ]),
        );
    }

    /**
     * Wraps one field per locale in a tab set.
     *
     * @param  callable(string): Field  $field
     */
    private static function tabs(string $name, string $label, callable $field): Tabs
    {
        return Tabs::make($label)
            ->tabs(array_map(
                fn (string $locale, string $tabLabel) => Tab::make($tabLabel)
                    ->schema([$field($locale)]),
                array_keys(self::LOCALES),
                array_values(self::LOCALES),
            ))
            ->contained(false);
    }
}
