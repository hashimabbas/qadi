<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Tables;

use App\Enums\Gender;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('gallery')
                    ->label('')
                    ->collection('gallery')
                    ->conversion('thumb')
                    ->limit(1)
                    ->square(),

                TextColumn::make('name')
                    ->label('Fragrance')
                    ->weight('medium')
                    ->description(fn (Product $record): string => $record->slug)
                    ->searchable(query: fn (Builder $query, string $search) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")),

                TextColumn::make('family.name')
                    ->label('Family')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                TextColumn::make('gender')
                    ->label('For')
                    ->formatStateUsing(fn (Gender $state): string => $state->label())
                    ->badge(),

                TextColumn::make('variants_count')
                    ->label('Sizes')
                    ->counts('variants')
                    ->badge()
                    ->alignCenter(),

                TextColumn::make('variants_min_price')
                    ->label('From')
                    ->min('variants', 'price')
                    ->money('EGP')
                    ->placeholder('—'),

                TextColumn::make('variants_sum_stock_quantity')
                    ->label('Stock')
                    ->sum('variants', 'stock_quantity')
                    ->alignCenter()
                    // Red at zero, amber while it is running out.
                    ->color(fn (?string $state): string => match (true) {
                        $state === null || (int) $state === 0 => 'danger',
                        (int) $state <= 10 => 'warning',
                        default => 'success',
                    }),

                IconColumn::make('is_active')
                    ->label('Live')
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('fragrance_family_id')
                    ->label('Family')
                    ->relationship('family', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => (string) $record->name)
                    ->searchable()
                    ->preload(),

                SelectFilter::make('gender')
                    ->label('Intended for')
                    ->options(Gender::options()),

                TernaryFilter::make('is_active')->label('Live'),
                TernaryFilter::make('is_featured')->label('Featured'),

                // Anything a customer cannot currently buy, for whatever
                // reason — the list staff actually need before a campaign.
                TernaryFilter::make('out_of_stock')
                    ->label('Out of stock')
                    ->queries(
                        true: fn (Builder $query) => $query->whereDoesntHave(
                            'variants',
                            fn (Builder $q) => $q->where('is_active', true)
                                ->where(fn (Builder $q) => $q
                                    ->where('stock_quantity', '>', 0)
                                    ->orWhere('allow_backorder', true)),
                        ),
                        false: fn (Builder $query) => $query->whereHas(
                            'variants',
                            fn (Builder $q) => $q->where('is_active', true)
                                ->where(fn (Builder $q) => $q
                                    ->where('stock_quantity', '>', 0)
                                    ->orWhere('allow_backorder', true)),
                        ),
                        blank: fn (Builder $query) => $query,
                    ),

                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
