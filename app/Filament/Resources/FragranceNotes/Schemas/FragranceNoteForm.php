<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceNotes\Schemas;

use App\Filament\Support\Translated;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FragranceNoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->description('A raw material such as bergamot, oud or Damask rose. Notes are shared across the whole catalogue and placed into each fragrance\'s pyramid from the product page.')
                ->schema([
                    Translated::text('name', 'Name', required: true),

                    TextInput::make('slug')
                        ->label('URL slug')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Generated from the English name when left blank.'),
                ])
                ->columns(1),
        ]);
    }
}
