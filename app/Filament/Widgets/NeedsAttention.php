<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PanelArea;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\ProductVariant;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * The queue, not the scoreboard.
 *
 * Every number here is work somebody has to do, so each one is a link to
 * the list that holds it and each goes quiet — grey, no icon — when there
 * is nothing to do. A dashboard that shows four noisy zeros teaches staff
 * to stop reading it.
 */
class NeedsAttention extends StatsOverviewWidget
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

    protected ?string $heading = 'Needs you';

    protected static ?int $sort = -3;

    protected function getStats(): array
    {
        return [
            $this->transfersToReview(),
            $this->expiredHolds(),
            $this->unansweredMessages(),
            $this->soldOut(),
        ];
    }

    /**
     * Nobody is paid until a person looks at the transfer receipt — DECISIONS
     * 15. This is the one queue the shop cannot run without.
     */
    private function transfersToReview(): Stat
    {
        $count = Order::query()->awaitingPayment()->count();

        return Stat::make('Transfers to review', $count)
            ->description($count === 0 ? 'Nothing waiting' : 'A person must confirm each one')
            ->descriptionIcon($count === 0 ? Heroicon::Check : Heroicon::ExclamationTriangle)
            ->color($count === 0 ? 'gray' : 'warning')
            ->icon(Heroicon::OutlinedBanknotes)
            ->url(OrderResource::getUrl());
    }

    /** A hold that ran out still blocks stock until somebody decides. */
    private function expiredHolds(): Stat
    {
        $count = Order::query()->expired()->count();

        return Stat::make('Holds run out', $count)
            ->description($count === 0 ? 'No order is overdue' : 'Past the payment window')
            ->descriptionIcon($count === 0 ? Heroicon::Check : Heroicon::Clock)
            ->color($count === 0 ? 'gray' : 'danger')
            ->icon(Heroicon::OutlinedClock)
            ->url(OrderResource::getUrl());
    }

    private function unansweredMessages(): Stat
    {
        $count = ContactMessage::query()->unhandled()->count();

        return Stat::make('Unanswered messages', $count)
            ->description($count === 0 ? 'The inbox is clear' : 'From the contact page')
            ->descriptionIcon($count === 0 ? Heroicon::Check : Heroicon::ChatBubbleLeftRight)
            ->color($count === 0 ? 'gray' : 'warning')
            ->icon(Heroicon::OutlinedEnvelope)
            ->url(ContactMessageResource::getUrl());
    }

    /**
     * An active variant with no stock is still on the shelf in the shop and
     * still disappoints a customer at checkout.
     */
    private function soldOut(): Stat
    {
        $count = ProductVariant::query()
            ->where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->count();

        return Stat::make('Sold out, still listed', $count)
            ->description($count === 0 ? 'Every listed size is in stock' : 'Listed with no stock behind it')
            ->descriptionIcon($count === 0 ? Heroicon::Check : Heroicon::ArchiveBoxXMark)
            ->color($count === 0 ? 'gray' : 'danger')
            ->icon(Heroicon::OutlinedArchiveBox)
            ->url(ProductResource::getUrl());
    }
}
