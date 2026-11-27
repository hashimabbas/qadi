<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('placed_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Order')
                    ->searchable()
                    ->copyable()
                    ->weight('medium'),

                TextColumn::make('placed_at')
                    ->label('Placed')
                    ->since()
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $record): string => $record->customer_phone)
                    // Phone first: a customer calling about an order says
                    // their number long before they find the order number.
                    ->searchable(['customer_name', 'customer_phone']),

                TextColumn::make('governorate.name')
                    ->label('To')
                    ->formatStateUsing(fn (Order $record): string => (string) $record->governorate->name),

                TextColumn::make('total')
                    ->label('Total')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid => 'success',
                        PaymentStatus::AwaitingReview => 'warning',
                        PaymentStatus::Rejected => 'danger',
                        PaymentStatus::Pending => 'gray',
                    })
                    ->description(fn (Order $record): string => $record->payment_method->label()),

                TextColumn::make('payment_due_at')
                    ->label('Holds until')
                    ->since()
                    ->placeholder('—')
                    ->color(fn (Order $record): string => $record->payment_due_at?->isPast() ? 'danger' : 'gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => match ($state) {
                        OrderStatus::Delivered => 'success',
                        OrderStatus::Cancelled => 'danger',
                        OrderStatus::Shipped => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(OrderStatus::options()),
                SelectFilter::make('payment_status')
                    ->label('Payment')
                    ->options(PaymentStatus::options()),
                SelectFilter::make('payment_method')
                    ->label('Method')
                    ->options(PaymentMethod::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                ...OrderActions::all(),
            ])
            // No delete, and no bulk anything: an order is a record of
            // something that happened, and cancelling is the way to undo.
            ->toolbarActions([]);
    }
}
