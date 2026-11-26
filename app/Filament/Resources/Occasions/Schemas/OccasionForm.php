<?php

declare(strict_types=1);

namespace App\Filament\Resources\Occasions\Schemas;

use App\Filament\Support\Translated;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OccasionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->description('When a fragrance is meant to be worn — daily, evening, special occasions.')
                ->schema([
                    Translated::text('name', 'Name', required: true),

                    TextInput::make('slug')
                        ->label('URL slug')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Generated from the English name when left blank.'),

                    TextInput::make('sort_order')
                        ->label('Display order')
                        ->numeric()
                        ->default(0)
                        ->required()
                        ->helperText('Lower numbers appear first.'),
                ])
                ->columns(1),
        ]);
    }
}
