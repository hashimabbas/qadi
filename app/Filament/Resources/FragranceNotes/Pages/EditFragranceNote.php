<?php

namespace App\Filament\Resources\FragranceNotes\Pages;

use App\Filament\Resources\FragranceNotes\FragranceNoteResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFragranceNote extends EditRecord
{
    protected static string $resource = FragranceNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
