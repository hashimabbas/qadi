<?php

declare(strict_types=1);

namespace App\Filament\Resources\FragranceFamilies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FragranceFamiliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    // `name` is a JSON column; the model's translatable
                    // cast resolves it to the active locale on read.
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('name', 'like', "%{$search}%"))
                    ->sortable(false),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('products_count')
                    ->label('Fragrances')
                    ->counts('products')
                    ->badge()
                    ->alignCenter(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
