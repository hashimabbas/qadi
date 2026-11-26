<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

/**
 * Folds a visitor's bag into their own the moment they sign in, so
 * nothing they chose before logging in is lost.
 */
class MergeGuestCart
{
    public function __construct(private readonly CartService $carts) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->carts->mergeGuestCartInto($event->user);
        }
    }
}
