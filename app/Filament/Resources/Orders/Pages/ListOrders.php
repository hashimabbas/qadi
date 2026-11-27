<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    /**
     * Tabs, not filters, for the two lists the manager lives in.
     *
     * Nothing else tells them a transfer is waiting: the money arrives
     * on WhatsApp, outside this system entirely. The oldest wait is
     * first, because that is the one closest to expiring.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'awaiting_payment' => Tab::make('Awaiting payment')
                ->badge(fn (): int => Order::query()->awaitingPayment()->count())
                ->badgeColor('warning')
                // Filament hands a bare Builder here, so the condition is
                // written out rather than reaching for the model scope —
                // it mirrors Order::scopeAwaitingPayment().
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('payment_status', PaymentStatus::AwaitingReview)
                    ->orderBy('payment_due_at')),

            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])
                    ->orderByDesc('placed_at')),

            'all' => Tab::make('All'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        // Open on the queue that has work in it, so the first thing the
        // manager sees is the thing that is waiting on them.
        return static::getResource()::getEloquentQuery()
            ->where('payment_status', PaymentStatus::AwaitingReview)
            ->exists()
            ? 'awaiting_payment'
            : 'open';
    }
}
