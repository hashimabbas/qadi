<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    /**
     * Two lists: the people still waiting, and everything.
     *
     * The waiting list is oldest first — in a queue of enquiries the
     * oldest is the one that has been ignored longest, which is the
     * opposite of how the "All" list reads.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'waiting' => Tab::make('Waiting')
                ->badge(fn (): int => ContactMessage::query()->unhandled()->count())
                ->badgeColor('warning')
                // Filament hands a bare Builder here, so the condition is
                // written out rather than reaching for the model scope.
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNull('handled_at')
                    ->orderBy('created_at')),

            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        // Open on the queue when it has something in it, so the first
        // thing the manager sees is somebody waiting.
        return static::getResource()::getEloquentQuery()
            ->whereNull('handled_at')
            ->exists()
            ? 'waiting'
            : 'all';
    }
}
