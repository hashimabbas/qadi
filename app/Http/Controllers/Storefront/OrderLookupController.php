<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderSummaryResource;
use App\Models\Order;
use App\Rules\EgyptianPhone;
use App\Support\Locale;
use App\Support\PlacedOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Finding an order again, without an account.
 *
 * A guest's confirmation page is proved by the token in its URL or by
 * the session that placed it. Both are losable: the session expires after
 * two hours, most buyers give no email (BRIEF.md 18), and a closed tab
 * takes the link with it. An order paid by bank transfer that cannot be
 * reopened is an order that dies — the buyer can no longer read the
 * account number or tell the shop the transfer has gone out.
 *
 * So the phone number is the key, because it is the one thing the
 * customer certainly knows and certainly gave. The order number is
 * accepted as well but never required: it is the half of the pair a
 * customer who lost the link does not have.
 *
 * **This is a deliberate trade-off.** Anyone who knows a number can see
 * that it has orders and open them, which is why the lookup is rate
 * limited twice over, says nothing about why it failed, and lists only
 * what `OrderSummaryResource` carries. The alternative — a code sent by
 * SMS or WhatsApp — needs a gateway the shop does not have, and would
 * put a wall in front of the customers this page exists to rescue.
 * `DECISIONS.md` 23.
 */
class OrderLookupController extends Controller
{
    /** Enough to cover a repeat customer; not enough to be a report. */
    private const MAX_RESULTS = 10;

    /** Lookups allowed against one phone number per hour. */
    private const PER_PHONE_ATTEMPTS = 12;

    public function show(Request $request): Response
    {
        return Inertia::render('orders/track', [
            // What this browser has already proved it may read — orders
            // it placed, and orders a lookup found. After a successful
            // lookup this is the result list, which is why the POST
            // redirects here rather than rendering: a refresh then shows
            // the same thing instead of repeating the search.
            'orders' => $this->remembered($request),
        ]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', new EgyptianPhone],
            'number' => ['nullable', 'string', 'max:24'],
        ]);

        // Validated, so `normalise` cannot return null here.
        $phone = (string) EgyptianPhone::normalise($validated['phone']);

        $this->assertNotGrinding($phone);

        $number = $this->normaliseNumber($validated['number'] ?? null);

        $orders = Order::query()
            ->where('customer_phone', $phone)
            ->when($number !== null, fn ($query) => $query->where('number', $number))
            ->withCount('items')
            ->orderByDesc('placed_at')
            ->limit(self::MAX_RESULTS)
            ->get();

        if ($orders->isEmpty()) {
            // One message for every kind of miss. Telling a stranger
            // that the phone is right and the order number wrong — or
            // the reverse — answers the question they were asking.
            throw ValidationException::withMessages([
                'phone' => __('orders.track.not_found'),
            ]);
        }

        // The phone proved ownership, so the session now carries it and
        // the order pages need no token in their URLs.
        PlacedOrders::remember($request->session(), ...$orders->all());

        if ($orders->count() === 1) {
            return redirect()->to(Locale::route('orders.show', [
                'order' => $orders->first()->number,
            ]));
        }

        return redirect()->to(Locale::route('orders.track'));
    }

    /* ---------------------------------------------------------------- */

    /**
     * Counts attempts against the phone number as well as the address.
     *
     * The route is throttled per IP, which stops one browser grinding
     * through numbers. It does nothing about the opposite shape — many
     * addresses working on one number — and since the phone is the whole
     * credential here, that is the attack worth paying for. Counted
     * before the query runs, so a miss costs an attacker the same as a
     * hit.
     *
     * @throws ValidationException
     */
    private function assertNotGrinding(string $phone): void
    {
        $key = 'order-lookup:'.$phone;

        if (RateLimiter::tooManyAttempts($key, self::PER_PHONE_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'phone' => __('orders.track.throttled', [
                    'minutes' => (int) ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        RateLimiter::hit($key, 3600);
    }

    /**
     * The order number however the customer read it off their screen.
     *
     * `QD-10006` is what the shop prints; `qd 10006` and `10006` are what
     * people type. Nothing is rejected here — an unrecognisable number
     * simply finds no order, and says so in the one message this page
     * ever gives.
     */
    private function normaliseNumber(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        return $digits === '' ? null : 'QD-'.$digits;
    }

    /** @return array<int, array<string, mixed>> */
    private function remembered(Request $request): array
    {
        $numbers = PlacedOrders::numbers($request->session());

        if ($numbers === []) {
            return [];
        }

        $orders = Order::query()
            ->whereIn('number', $numbers)
            ->withCount('items')
            ->orderByDesc('placed_at')
            ->get();

        return OrderSummaryResource::collection($orders)->resolve();
    }
}
