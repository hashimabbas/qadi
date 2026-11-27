<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

/**
 * Releases orders whose bank transfer never arrived.
 *
 * Stock is held from the moment an order is placed, so the wait for a
 * transfer cannot be open-ended — otherwise one unpaid order can keep
 * the last bottle off the shelf for ever. The window is a setting; the
 * client has not fixed it yet and it defaults to 48 hours.
 */
class ExpireUnpaidOrders extends Command
{
    protected $signature = 'qadi:expire-orders';

    protected $description = 'Cancel bank-transfer orders whose payment window has passed, releasing their stock';

    public function handle(OrderService $orders): int
    {
        $count = $orders->expireUnpaid();

        $this->info($count === 0
            ? 'Nothing to expire.'
            : "Cancelled {$count} unpaid order(s) and returned their stock.");

        return self::SUCCESS;
    }
}
