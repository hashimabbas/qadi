<?php

namespace App\Filament\Resources\FragranceNotes\Pages;

use App\Filament\Resources\FragranceNotes\FragranceNoteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFragranceNotes extends ListRecords
{
    protected static string $resource = FragranceNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
