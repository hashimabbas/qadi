<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceNotes;

use App\Filament\Resources\FragranceNotes\Pages\CreateFragranceNote;
use App\Filament\Resources\FragranceNotes\Pages\EditFragranceNote;
use App\Filament\Resources\FragranceNotes\Pages\ListFragranceNotes;
use App\Filament\Resources\FragranceNotes\Schemas\FragranceNoteForm;
use App\Filament\Resources\FragranceNotes\Tables\FragranceNotesTable;
use App\Models\FragranceNote;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FragranceNoteResource extends Resource
{
    protected static ?string $model = FragranceNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Notes';

    protected static ?string $modelLabel = 'Fragrance note';

    protected static ?string $pluralModelLabel = 'Fragrance notes';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return FragranceNoteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FragranceNotesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFragranceNotes::route('/'),
            'create' => CreateFragranceNote::route('/create'),
            'edit' => EditFragranceNote::route('/{record}/edit'),
        ];
    }
}
