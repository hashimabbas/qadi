<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PanelArea;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/**
 * The five most recent orders, as a way in rather than a report.
 *
 * It repeats columns from `OrdersTable` on purpose instead of reusing it:
 * that table is for working through a queue — it searches, filters, sorts
 * and acts — and none of that belongs in a dashboard card. What is shared
 * is the money column's currency and the status colours, and those are
 * read off the same enums, so they cannot drift.
 */
class LatestOrders extends TableWidget
{
    /**
     * Every number on it is an order, so the dashboard shows it only to
     * somebody who is allowed to open the orders list. A widget is not
     * covered by the resource's policy: it renders on the dashboard,
     * which has no model of its own.
     */
    public static function canView(): bool
    {
        return Auth::user()?->can(PanelArea::Orders->viewPermission()) === true;
    }

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest orders')
            ->query(
                // Five rows, not a page of them. `governorate` is printed for
                // every row, so eager-load it or the card costs six queries
                // instead of two.
                Order::query()->with('governorate')->latest('placed_at')->limit(5)
            )
            ->paginated(false)
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('They appear here the moment one is placed.')
            ->columns([
                TextColumn::make('number')
                    ->label('Order')
                    ->weight('medium'),

                TextColumn::make('placed_at')
                    ->label('Placed')
                    ->since(),

                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $record): string => $record->customer_phone),

                TextColumn::make('governorate.name')
                    ->label('To')
                    ->formatStateUsing(fn (Order $record): string => (string) $record->governorate->name),

                TextColumn::make('total')
                    ->label('Total')
                    ->money('EGP'),

                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid => 'success',
                        PaymentStatus::AwaitingReview => 'warning',
                        PaymentStatus::Rejected => 'danger',
                        PaymentStatus::Pending => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label()),
            ])
            // The row is the link; the dashboard has no room for an actions
            // column, and the order page is the only thing anyone wants.
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]));
    }
}
