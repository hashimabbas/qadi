<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the customer pays.
 *
 * Two, because the client has no payment gateway — see DECISIONS.md 14.
 * It stays an enum so adding one later is a case and a controller, not a
 * reshaping of the orders table.
 */
enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return __("orders.payment_method.{$this->value}");
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    /** True when the shop waits for money before it packs anything. */
    public function needsReview(): bool
    {
        return $this === self::BankTransfer;
    }
}
