<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceFamilies;

use App\Filament\Resources\FragranceFamilies\Pages\CreateFragranceFamily;
use App\Filament\Resources\FragranceFamilies\Pages\EditFragranceFamily;
use App\Filament\Resources\FragranceFamilies\Pages\ListFragranceFamilies;
use App\Filament\Resources\FragranceFamilies\Schemas\FragranceFamilyForm;
use App\Filament\Resources\FragranceFamilies\Tables\FragranceFamiliesTable;
use App\Models\FragranceFamily;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FragranceFamilyResource extends Resource
{
    protected static ?string $model = FragranceFamily::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Families';

    protected static ?string $modelLabel = 'Olfactory family';

    protected static ?string $pluralModelLabel = 'Olfactory families';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return FragranceFamilyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FragranceFamiliesTable::configure($table);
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
            'index' => ListFragranceFamilies::route('/'),
            'create' => CreateFragranceFamily::route('/create'),
            'edit' => EditFragranceFamily::route('/{record}/edit'),
        ];
    }
}
