<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceFamilies\Schemas;

use App\Filament\Support\Translated;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FragranceFamilyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Translated::text('name', 'Name', required: true),
                Translated::textarea('description', 'Description'),

                TextInput::make('slug')
                    ->label('URL slug')
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Left blank, it is generated from the English name. Once published, changing it breaks existing links.'),

                TextInput::make('sort_order')
                    ->label('Display order')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->helperText('Lower numbers appear first.'),
            ])->columns(1),
        ]);
    }
}
