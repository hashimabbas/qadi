<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Whether the money has arrived.
 *
 * `AwaitingReview` is the state a bank transfer sits in while a human
 * compares the notice the buyer sent on WhatsApp against the account.
 * Nothing in the software may move an order out of it — see
 * DECISIONS.md 15.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case AwaitingReview = 'awaiting_review';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __("orders.payment_status.{$this->value}");
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
