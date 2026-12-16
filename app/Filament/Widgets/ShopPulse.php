<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\PanelArea;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * How the shop is doing, over the last 30 days against the 30 before it.
 *
 * A bare number says nothing — 40 orders is good or bad only next to last
 * month's. Every stat carries its own change and a daily sparkline, and
 * the comparison window is the same length so the figures are comparable.
 *
 * Money is counted only once it is real: a cash order is money when it is
 * delivered, a transfer when a person has confirmed it, which is what
 * `PaymentStatus::Paid` means in both cases.
 */
class ShopPulse extends StatsOverviewWidget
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

    protected ?string $heading = 'The last 30 days';

    protected static ?int $sort = -2;

    /** Long enough to show a trend, short enough to stay a sparkline. */
    private const WINDOW = 30;

    protected function getStats(): array
    {
        $now = CarbonImmutable::now();
        $start = $now->subDays(self::WINDOW)->startOfDay();
        $previousStart = $start->subDays(self::WINDOW);

        return [
            $this->orders($start, $previousStart),
            $this->revenue($start, $previousStart),
            $this->averageOrder($start),
        ];
    }

    private function orders(CarbonImmutable $start, CarbonImmutable $previousStart): Stat
    {
        $current = $this->placedSince($start)->count();
        $previous = Order::query()
            ->whereBetween('placed_at', [$previousStart, $start])
            ->count();

        return Stat::make('Orders placed', (string) $current)
            ->description($this->changeFrom($previous, $current))
            ->descriptionIcon($this->arrowFor($previous, $current))
            ->color($this->colorFor($previous, $current))
            ->icon(Heroicon::OutlinedShoppingBag)
            ->chart($this->dailyCounts($start));
    }

    private function revenue(CarbonImmutable $start, CarbonImmutable $previousStart): Stat
    {
        $current = (float) $this->placedSince($start)->where('payment_status', PaymentStatus::Paid)->sum('total');
        $previous = (float) Order::query()
            ->whereBetween('placed_at', [$previousStart, $start])
            ->where('payment_status', PaymentStatus::Paid)
            ->sum('total');

        return Stat::make('Money in', Money::format($current, 'en'))
            ->description($this->changeFrom($previous, $current).' · paid orders only')
            ->descriptionIcon($this->arrowFor($previous, $current))
            ->color($this->colorFor($previous, $current))
            ->icon(Heroicon::OutlinedBanknotes);
    }

    private function averageOrder(CarbonImmutable $start): Stat
    {
        $paid = $this->placedSince($start)->where('payment_status', PaymentStatus::Paid);
        $count = $paid->count();

        // No paid orders is not an average of zero; it is no average at all.
        if ($count === 0) {
            return Stat::make('Average order', '—')
                ->description('No paid order in the window')
                ->color('gray')
                ->icon(Heroicon::OutlinedCalculator);
        }

        return Stat::make('Average order', Money::format((float) $paid->sum('total') / $count, 'en'))
            ->description('Across '.$count.' paid '.($count === 1 ? 'order' : 'orders'))
            ->color('gray')
            ->icon(Heroicon::OutlinedCalculator);
    }

    /** @return Builder<Order> */
    private function placedSince(CarbonImmutable $start): Builder
    {
        return Order::query()->where('placed_at', '>=', $start);
    }

    /**
     * One number per day, zeros included.
     *
     * Grouping in SQL would skip the quiet days and draw a line that lies
     * about the shape, so the days are laid out here and filled from the
     * grouped result.
     *
     * @return array<int, int>
     */
    private function dailyCounts(CarbonImmutable $start): array
    {
        // `placed_at` is NOT NULL on the table, so there is no missing date
        // to defend against here.
        $counts = $this->placedSince($start)
            ->get(['placed_at'])
            ->groupBy(fn (Order $order): string => $order->placed_at->toDateString())
            ->map(fn (Collection $day): int => $day->count());

        return collect(range(0, self::WINDOW - 1))
            ->map(fn (int $offset): int => $counts->get($start->addDays($offset)->toDateString(), 0))
            ->all();
    }

    private function changeFrom(float $previous, float $current): string
    {
        // Growth from nothing has no percentage; say so rather than print ∞.
        if ($previous <= 0.0) {
            return $current > 0.0 ? 'New in this window' : 'Nothing in either window';
        }

        $change = round((($current - $previous) / $previous) * 100);

        if ($change === 0.0) {
            return 'Level with the 30 days before';
        }

        return ($change > 0 ? '+' : '').$change.'% on the 30 days before';
    }

    private function arrowFor(float $previous, float $current): ?Heroicon
    {
        if ($previous <= 0.0 || $current === $previous) {
            return null;
        }

        return $current > $previous ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown;
    }

    private function colorFor(float $previous, float $current): string
    {
        if ($previous <= 0.0 || $current === $previous) {
            return 'gray';
        }

        return $current > $previous ? 'success' : 'danger';
    }
}
