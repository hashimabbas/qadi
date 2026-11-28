<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Newest first in the "All" list; the queue tab overrides this
            // to oldest first, because there the oldest wait is the rudest.
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('From')
                    ->description(fn (ContactMessage $record): string => $record->phone)
                    // Phone first: somebody ringing back says their number,
                    // not the spelling of their name.
                    ->searchable(['phone', 'name', 'email']),

                TextColumn::make('topic')
                    ->label('About')
                    ->badge()
                    ->formatStateUsing(fn (ContactTopic $state): string => $state->adminLabel())
                    ->color(fn (ContactTopic $state): string => $state->isUrgent() ? 'warning' : 'gray'),

                TextColumn::make('message')
                    ->label('Message')
                    // Enough to triage without opening the record, and the
                    // full text is one click away.
                    ->formatStateUsing(fn (string $state): string => Str::limit($state, 70))
                    ->wrap()
                    ->searchable(),

                TextColumn::make('locale')
                    ->label('Language')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'ar' ? 'Arabic' : 'English')
                    ->color('gray'),

                TextColumn::make('handled_at')
                    ->label('Handled')
                    ->since()
                    ->placeholder('— waiting')
                    ->description(fn (ContactMessage $record): ?string => $record->handler?->name)
                    ->color(fn (ContactMessage $record): string => $record->isHandled() ? 'success' : 'warning')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('topic')
                    ->label('About')
                    ->options(ContactTopic::adminOptions()),

                SelectFilter::make('locale')
                    ->label('Language')
                    ->options(['ar' => 'Arabic', 'en' => 'English']),

                Filter::make('unhandled')
                    ->label('Waiting for an answer')
                    ->query(fn (Builder $query): Builder => $query->whereNull('handled_at')),
            ])
            ->recordActions([
                ViewAction::make(),
                ...ContactMessageActions::all(),
            ])
            // No bulk anything: deleting messages in a sweep is how a real
            // enquiry goes out with the spam.
            ->toolbarActions([]);
    }
}
