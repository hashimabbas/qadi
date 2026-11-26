<?php

declare(strict_types=1);

namespace App\Filament\Resources\Governorates\Schemas;

use App\Filament\Support\Translated;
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
            ])->columns(1),

            Section::make('Delivery')
                ->description('What the courier charges and how long it takes.')
                ->schema([
                    TextInput::make('shipping_fee')
                        ->label('Delivery charge')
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
