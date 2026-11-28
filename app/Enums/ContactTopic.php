<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a contact message is about.
 *
 * It exists so the manager can triage a morning's messages without
 * reading all of them: an order that has gone wrong is urgent, a
 * stockist enquiry is money, and the rest can wait until the afternoon.
 *
 * The labels are translated, because the customer picks one of these in
 * their own language and the admin reads them in English.
 */
enum ContactTopic: string
{
    case Order = 'order';
    case Fragrance = 'fragrance';
    case Wholesale = 'wholesale';
    case Other = 'other';

    public function label(): string
    {
        return __("contact.topics.{$this->value}");
    }

    /** The label in English, whatever the request's locale is — the admin. */
    public function adminLabel(): string
    {
        return __("contact.topics.{$this->value}", locale: 'en');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }

    /** @return array<string, string> */
    public static function adminOptions(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->adminLabel()])
            ->all();
    }

    /** The two the manager is expected to answer the same day. */
    public function isUrgent(): bool
    {
        return $this === self::Order || $this === self::Wholesale;
    }
}
