<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where an order is in its life, as the shop sees it.
 *
 * Payment is tracked separately: a cash-on-delivery order can be shipped
 * while still unpaid, and a bank transfer can be paid before anything is
 * packed. Collapsing the two would make one of those states unsayable.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __("orders.status.{$this->value}");
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    /** Still occupying stock. A cancelled order gives its stock back. */
    public function isOpen(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * The statuses a staff member may move this one to.
     *
     * Deliberately one-way: an order that was delivered is history, and
     * walking it backwards would mean undoing a stock movement nobody
     * recorded. Mistakes are fixed by a new order, not by rewinding.
     *
     * @return list<self>
     */
    public function nextStates(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        };
    }
}
