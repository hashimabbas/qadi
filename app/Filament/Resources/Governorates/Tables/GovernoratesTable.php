<?php

declare(strict_types=1);

namespace App\Filament\Resources\Governorates\Tables;

use App\Enums\ShippingCountry;
use App\Models\Governorate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class GovernoratesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->groups(['country'])
            ->reorderable('sort_order')
            ->paginated([27, 50, 'all'])
            ->columns([
                TextColumn::make('name')
                    ->label('Destination')
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")),

                TextColumn::make('shipping_fee')
                    ->label('Delivery')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('delivery_days_min')
                    ->label('Window')
                    ->formatStateUsing(fn (Governorate $record): string => $record->deliveryWindow()),

                TextColumn::make('country')
                    ->label('Country')
                    ->formatStateUsing(fn (ShippingCountry $state): string => $state->label())
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Delivering')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Delivering'),
                SelectFilter::make('country')
                    ->label('Country')
                    ->options(ShippingCountry::options()),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            // Deliberately no delete action: a destination is referenced
            // by carts and by orders. Switch one off instead.
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
