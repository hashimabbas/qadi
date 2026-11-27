<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\Gender;
use App\Enums\NoteLayer;
use App\Filament\Support\Translated;
use App\Models\FragranceNote;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Product')->tabs([
                    self::detailsTab(),
                    self::pyramidTab(),
                    self::sizesTab(),
                    self::imagesTab(),
                    self::publishingTab(),
                ]),
            ]);
    }

    /* ---------------------------------------------------------------- */

    private static function detailsTab(): Tab
    {
        return Tab::make('Details')
            ->icon(Heroicon::OutlinedSparkles)
            ->schema([
                Section::make('Copy')->schema([
                    Translated::text('name', 'Name', required: true),
                    Translated::text('tagline', 'Tagline', maxLength: 180),
                    Translated::textarea('description', 'Short description'),
                    Translated::richText('story', 'The story'),
                ]),

                Section::make('Classification')->schema([
                    Grid::make(2)->schema([
                        Select::make('fragrance_family_id')
                            ->label('Olfactory family')
                            ->relationship('family', 'slug')
                            // The relationship's `name` is a JSON column,
                            // so resolve the label through the model to get
                            // the current locale rather than raw JSON.
                            ->getOptionLabelFromRecordUsing(
                                fn ($record): string => (string) $record->name,
                            )
                            ->searchable()
                            ->preload(),

                        Select::make('gender')
                            ->label('Intended for')
                            ->options(Gender::options())
                            ->default(Gender::Unisex->value)
                            ->required(),
                    ]),

                    Select::make('occasions')
                        ->label('Occasions')
                        ->relationship('occasions', 'slug')
                        ->getOptionLabelFromRecordUsing(
                            fn ($record): string => (string) $record->name,
                        )
                        ->multiple()
                        ->searchable()
                        ->preload(),
                ]),
            ]);
    }

    /* ---------------------------------------------------------------- */

    private static function pyramidTab(): Tab
    {
        return Tab::make('Fragrance pyramid')
            ->icon(Heroicon::OutlinedBeaker)
            ->schema([
                Section::make()
                    ->description('Top notes open the scent, heart notes carry it, base notes are what lingers. A note may appear in more than one tier.')
                    ->schema([
                        Repeater::make('noteAssignments')
                            ->hiddenLabel()
                            ->relationship()
                            // Ordering lives on the join row, which is why
                            // this repeater edits ProductNote directly
                            // rather than the many-to-many relation.
                            ->orderColumn('sort_order')
                            ->addActionLabel('Add note')
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                Select::make('fragrance_note_id')
                                    ->label('Note')
                                    ->options(fn () => FragranceNote::query()
                                        ->get()
                                        ->mapWithKeys(fn (FragranceNote $note) => [
                                            $note->id => (string) $note->name,
                                        ]))
                                    ->searchable()
                                    ->required(),

                                Select::make('layer')
                                    ->label('Tier')
                                    ->options(NoteLayer::options())
                                    ->default(NoteLayer::Top->value)
                                    ->required(),
                            ])
                            // Repeater rows collapse to this label, so a
                            // long pyramid stays readable.
                            ->itemLabel(function (array $state): ?string {
                                $id = $state['fragrance_note_id'] ?? null;

                                if (blank($id)) {
                                    return null;
                                }

                                $note = FragranceNote::query()->whereKey($id)->first();

                                return $note === null ? null : (string) $note->name;
                            }),
                    ]),
            ]);
    }

    /* ---------------------------------------------------------------- */

    private static function sizesTab(): Tab
    {
        return Tab::make('Sizes & pricing')
            ->icon(Heroicon::OutlinedBanknotes)
            ->schema([
                Section::make()
                    ->description('Each bottle size is sold separately, with its own SKU, price and stock. A fragrance needs at least one size before it can go on sale.')
                    ->schema([
                        Repeater::make('variants')
                            ->hiddenLabel()
                            ->relationship()
                            ->orderColumn('sort_order')
                            ->addActionLabel('Add a size')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->columns(3)
                            // The per-field `unique` rule only consults the
                            // database, so two new rows sharing a SKU would
                            // both pass it. Catch that here, before saving.
                            ->rules([
                                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                    $skus = array_filter(array_map(
                                        fn (array $row): ?string => $row['sku'] ?? null,
                                        is_array($value) ? $value : [],
                                    ));

                                    if (count($skus) !== count(array_unique($skus))) {
                                        $fail('Each size needs its own SKU.');
                                    }
                                },
                            ])
                            ->itemLabel(fn (array $state): ?string => filled($state['size_ml'] ?? null)
                                ? "{$state['size_ml']} ml"
                                : null)
                            ->schema([
                                TextInput::make('size_ml')
                                    ->label('Size (ml)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(1000)
                                    ->required(),

                                TextInput::make('sku')
                                    ->label('SKU')
                                    // Generated from the slug and the size
                                    // when left empty — the client keeps no
                                    // SKUs of their own. See DECISIONS.md 16.
                                    ->placeholder('Generated')
                                    ->helperText('Leave empty and one is made from the name and size.')
                                    ->maxLength(255)
                                    ->unique(
                                        table: 'product_variants',
                                        column: 'sku',
                                        ignoreRecord: true,
                                    ),

                                TextInput::make('barcode')
                                    ->label('Barcode')
                                    ->maxLength(255),

                                TextInput::make('price')
                                    ->label('Price')
                                    ->prefix('EGP')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(),

                                TextInput::make('compare_at_price')
                                    ->label('Was')
                                    ->prefix('EGP')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Shown struck through. Leave empty when not on offer.')
                                    ->gt('price'),

                                TextInput::make('box_price')
                                    ->label('Price with gift box')
                                    ->prefix('EGP')
                                    ->numeric()
                                    ->minValue(0)
                                    // The whole price, not the extra, so
                                    // staff type the number the customer
                                    // sees. It must beat the bare price,
                                    // or the choice makes no sense.
                                    ->gt('price')
                                    ->helperText('Leave empty when this size is not sold in a box.'),

                                TextInput::make('cost')
                                    ->label('Cost')
                                    ->prefix('EGP')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Internal only — never shown to customers.'),

                                TextInput::make('stock_quantity')
                                    ->label('In stock')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),

                                TextInput::make('low_stock_threshold')
                                    ->label('Low-stock alert at')
                                    ->numeric()
                                    ->default(5)
                                    ->required(),

                                Grid::make(1)->schema([
                                    Toggle::make('allow_backorder')
                                        ->label('Sell when out of stock'),
                                    Toggle::make('is_default')
                                        ->label('Pre-selected size'),
                                    Toggle::make('is_active')
                                        ->label('Available to buy')
                                        ->default(true),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /* ---------------------------------------------------------------- */

    private static function imagesTab(): Tab
    {
        return Tab::make('Images')
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                Section::make('The bottle, without its box')
                    ->description('Bottle shots. The first image is used as the catalogue thumbnail — drag to reorder.')
                    ->schema([
                        ProductMedia::gallery(),
                    ]),

                Grid::make(2)->schema([
                    Section::make('With the gift box')
                        ->description('Optional. Shown when a customer chooses the boxed price.')
                        ->schema([
                            ProductMedia::box(),
                        ]),

                    Section::make('Spare image')
                        ->description('Optional. A detail shot, the cap, the box open.')
                        ->schema([
                            ProductMedia::extra(),
                        ]),
                ]),

                Section::make('Hero banner')
                    ->description('One wide lifestyle image for the top of the product page.')
                    ->schema([
                        ProductMedia::banner(),
                    ]),
            ]);
    }

    /* ---------------------------------------------------------------- */

    private static function publishingTab(): Tab
    {
        return Tab::make('Publishing')
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->schema([
                Section::make('Visibility')->schema([
                    Grid::make(2)->schema([
                        Toggle::make('is_active')
                            ->label('Live on the storefront')
                            ->helperText('A fragrance also needs at least one available size to appear.'),

                        Toggle::make('is_featured')
                            ->label('Feature on the home page'),
                    ]),

                    Grid::make(2)->schema([
                        DateTimePicker::make('published_at')
                            ->label('Publish at')
                            ->seconds(false)
                            ->helperText('Leave empty to publish as soon as it goes live.'),

                        TextInput::make('sort_order')
                            ->label('Display order')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ]),
                ]),

                Section::make('Search engines')
                    ->description('Optional overrides. Left empty, the name and description are used.')
                    ->collapsed()
                    ->schema([
                        TextInput::make('slug')
                            ->label('URL slug')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Generated from the English name when left blank. Changing it breaks existing links.'),

                        Translated::text('seo_title', 'Page title', maxLength: 70),
                        Translated::textarea('seo_description', 'Meta description', rows: 2, maxLength: 160),
                    ]),
            ]);
    }
}
