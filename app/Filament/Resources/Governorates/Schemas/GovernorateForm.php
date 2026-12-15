<?php

declare(strict_types=1);

namespace App\Filament\Resources\Governorates\Schemas;

use App\Enums\ShippingCountry;
use App\Filament\Support\Translated;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GovernorateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Translated::text('name', 'Name', required: true),

                TextInput::make('code')
                    ->label('Code')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in URLs and order records. Do not change it once orders exist.'),

                Select::make('country')
                    ->label('Country')
                    ->options(ShippingCountry::options())
                    ->default(ShippingCountry::Egypt->value)
                    ->required()
                    ->native(false)
                    // The checkout select groups by this, so a row filed
                    // under the wrong country reads as a governorate of it.
                    ->helperText('Egypt is listed governorate by governorate. Anywhere else is one row for the whole country.'),
            ])->columns(1),

            Section::make('Delivery')
                ->description('What the courier charges and how long it takes.')
                ->schema([
                    TextInput::make('shipping_fee')
                        ->label('Delivery charge')
                        // Every price in the shop is EGP, including a
                        // delivery charge to somewhere that does not use it.
                        ->helperText('In Egyptian pounds, wherever the order is going.')
                        ->prefix('EGP')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    Grid::make(2)->schema([
                        TextInput::make('delivery_days_min')
                            ->label('Fastest (days)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->required(),

                        TextInput::make('delivery_days_max')
                            ->label('Slowest (days)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->required()
                            // A window that ends before it starts would be
                            // quoted to customers as-is.
                            ->gte('delivery_days_min'),
                    ]),

                    Toggle::make('is_active')
                        ->label('Delivering here')
                        ->default(true)
                        ->helperText('Switched off, it disappears from checkout.'),

                    TextInput::make('sort_order')
                        ->label('Display order')
                        ->numeric()
                        ->default(0)
                        ->required(),
                ]),
        ]);
    }
}
