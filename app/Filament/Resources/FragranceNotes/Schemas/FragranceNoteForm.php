<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceNotes\Schemas;

use App\Filament\Support\Translated;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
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
                        ->helperText('Generated from the English name when left blank.')
                        ->unique(ignoreRecord: true),
                ])
                ->columns(1),

            Section::make('Picture')
                ->description('Shown beside this note in every fragrance pyramid that uses it. Square images read best — the editor crops to a square. Uploading again replaces the current picture; the bin icon removes it, and the pyramid then falls back to a lettered medallion.')
                ->schema([
                    SpatieMediaLibraryFileUpload::make('image')
                        ->hiddenLabel()
                        // Filament would otherwise use its own default disk,
                        // `local`, which is storage/app/private and serves no
                        // URL — see ProductMedia::DISK for the whole story.
                        ->disk('public')
                        ->collection('image')
                        ->image()
                        ->imageEditor()
                        // The pyramid draws every note in a square frame, so
                        // the crop is settled here rather than by CSS cutting
                        // the subject out of a portrait photo.
                        ->imageEditorAspectRatios(['1:1'])
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'image/avif',
                        ])
                        ->conversion('thumb'),
                ])
                ->columns(1),
        ]);
    }
}
