<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * One message, laid out for the person who has to answer it: who wrote,
 * in what language, what they said, and whether anyone has replied.
 */
class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Who wrote')->schema([
                Grid::make(4)->schema([
                    TextEntry::make('name')->label('Name'),
                    // Copyable because the manager rings or messages it.
                    TextEntry::make('phone')->label('Phone')->copyable(),
                    TextEntry::make('email')
                        ->label('Email')
                        ->copyable()
                        ->placeholder('— none given'),
                    TextEntry::make('created_at')->label('Received')->dateTime(),
                ]),
                Grid::make(3)->schema([
                    TextEntry::make('topic')
                        ->label('About')
                        ->badge()
                        ->formatStateUsing(fn (ContactTopic $state): string => $state->adminLabel()),
                    TextEntry::make('locale')
                        ->label('Wrote in')
                        // The language to answer in. Guessing it from the
                        // name is how a customer gets replied to in the
                        // wrong one.
                        ->formatStateUsing(fn (string $state): string => $state === 'ar' ? 'Arabic' : 'English'),
                    TextEntry::make('user.name')
                        ->label('Signed in as')
                        ->placeholder('— a guest'),
                ]),
            ]),

            Section::make('Message')->schema([
                TextEntry::make('message')
                    ->label('')
                    ->prose()
                    // The customer's own words, and nothing else: no
                    // markdown, no HTML, so nothing typed into a public
                    // form can render as markup in the admin.
                    ->columnSpanFull(),
            ]),

            Section::make('Handling')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('handled_at')
                        ->label('Handled')
                        ->dateTime()
                        ->placeholder('— still waiting'),
                    TextEntry::make('handler.name')
                        ->label('By')
                        ->placeholder('— nobody yet'),
                    TextEntry::make('staff_note')
                        ->label('Note')
                        ->placeholder('—'),
                ]),
            ])
                // Hidden until there is something to say, so a fresh
                // message is not three dashes and a heading.
                ->visible(fn (ContactMessage $record): bool => $record->isHandled() || $record->staff_note !== null),
        ]);
    }
}
