<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * One order, laid out for the person who has to act on it: who it is
 * for, what they owe, and what they said about paying.
 */
class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order')->schema([
                Grid::make(4)->schema([
                    TextEntry::make('number')->label('Number')->copyable(),
                    TextEntry::make('placed_at')->label('Placed')->dateTime(),
                    TextEntry::make('status')
                        ->label('Status')
                        ->formatStateUsing(fn ($state): string => $state->label())
                        ->badge(),
                    TextEntry::make('total')->label('Total')->money('EGP'),
                ]),
            ]),

            Section::make('Customer')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('customer_name')->label('Name'),
                    // Copyable because the manager rings this number.
                    TextEntry::make('customer_phone')->label('Phone')->copyable(),
                    TextEntry::make('customer_email')->label('Email')->placeholder('— none given'),
                ]),
                Grid::make(3)->schema([
                    TextEntry::make('governorate.name')
                        ->label('Governorate')
                        ->formatStateUsing(fn (Order $record): string => (string) $record->governorate->name),
                    TextEntry::make('city')->label('City or area'),
                    TextEntry::make('street')->label('Street'),
                ]),
                TextEntry::make('notes')->label('Notes from the customer')->placeholder('—'),
            ]),

            Section::make('Payment')->schema([
                Grid::make(4)->schema([
                    TextEntry::make('payment_method')
                        ->label('Method')
                        ->formatStateUsing(fn ($state): string => $state->label()),
                    TextEntry::make('payment_status')
                        ->label('Payment')
                        ->formatStateUsing(fn ($state): string => $state->label())
                        ->badge(),
                    TextEntry::make('payment_reference')
                        ->label('Reference the buyer gave')
                        ->placeholder('—'),
                    TextEntry::make('payment_due_at')
                        ->label('Holds until')
                        ->dateTime()
                        ->placeholder('—'),
                ]),
                Grid::make(3)->schema([
                    TextEntry::make('paymentReviewer.name')
                        ->label('Reviewed by')
                        ->placeholder('— not yet'),
                    TextEntry::make('payment_reviewed_at')->label('Reviewed at')->dateTime()->placeholder('—'),
                    TextEntry::make('payment_note')->label('Note')->placeholder('—'),
                ]),
            ]),

            Section::make('Lines')->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->schema([
                        Grid::make(4)->schema([
                            // The frozen copy, not the catalogue: this is
                            // what was bought, whatever the shop sells now.
                            TextEntry::make('product_name')
                                ->label('Fragrance')
                                ->formatStateUsing(fn (OrderItem $record): string => (string) $record->product_name),
                            TextEntry::make('size_ml')
                                ->label('Size')
                                ->formatStateUsing(fn (OrderItem $record): string => $record->sizeLabel()
                                    .($record->with_box ? ' · gift box' : '')),
                            TextEntry::make('quantity')->label('Qty'),
                            TextEntry::make('line_total')
                                ->label('Line')
                                ->formatStateUsing(fn (OrderItem $record): string => Money::format($record->line_total)),
                        ]),
                    ]),

                Grid::make(3)->schema([
                    TextEntry::make('subtotal')->label('Subtotal')->money('EGP'),
                    TextEntry::make('shipping_fee')->label('Delivery')->money('EGP'),
                    TextEntry::make('total')->label('Total')->money('EGP')->weight('bold'),
                ]),
            ]),
        ]);
    }
}
