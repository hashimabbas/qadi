<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Order;
use Illuminate\Contracts\Session\Session;

/**
 * The orders a browser has proved it is allowed to read.
 *
 * A guest has no account to check an order against, so ownership is
 * proved in one of three ways: the token in the confirmation URL, a
 * signed-in customer's own `user_id`, or this — the session remembering
 * what it placed, and what it looked up by phone and found.
 *
 * It lives here rather than in a controller because two of them write it
 * and both of them read it. The session key is a contract between
 * checkout and the lookup page; a second spelling of it in a second file
 * is a bug nobody would see until a customer could not open their order.
 */
final class PlacedOrders
{
    private const KEY = 'placed_orders';

    /** @param  Order|string  ...$orders  order numbers, or the orders themselves */
    public static function remember(Session $session, Order|string ...$orders): void
    {
        $numbers = array_map(
            static fn (Order|string $order): string => $order instanceof Order
                ? $order->number
                : $order,
            $orders,
        );

        // Unique, because the same order is looked up again whenever a
        // customer reloads the page they found it on, and the session
        // should not grow a row per visit.
        $session->put(self::KEY, array_values(array_unique(
            array_merge(self::numbers($session), $numbers),
        )));
    }

    public static function includes(Session $session, string $number): bool
    {
        return in_array($number, self::numbers($session), true);
    }

    /** @return list<string> */
    public static function numbers(Session $session): array
    {
        /** @var list<string> */
        return array_values(array_filter(
            (array) $session->get(self::KEY, []),
            'is_string',
        ));
    }
}
