<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Governorate;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everything that reads or changes a shopping bag.
 *
 * Kept out of the controllers so the same rules apply wherever a bag is
 * touched — the storefront, a future API, an admin acting for a customer
 * on the phone.
 */
class CartService
{
    /** The highest quantity of one size a customer may put in a bag. */
    public const MAX_PER_LINE = 10;

    private const SESSION_KEY = 'cart_token';

    /**
     * Where the bag's token is kept once the session has gone.
     *
     * `SESSION_LIFETIME` is 120 minutes, so a guest who closed the tab
     * and came back the next evening used to find an empty bag while the
     * row was still sitting in `carts` — the goods were there and nothing
     * knew they were theirs. Encrypted like every other cookie here, so
     * the token is not readable in the browser.
     */
    private const COOKIE_KEY = 'bag_token';

    /**
     * Sixty days, not forever: a bag is a passing intention, and this
     * identifies a device rather than a person. Long enough to cover a
     * customer who waits for payday, short enough that a shared machine
     * does not carry a stranger's bag indefinitely.
     */
    private const COOKIE_DAYS = 60;

    public function __construct(
        private readonly Session $session,
        private readonly Request $request,
    ) {}

    /* ---------------------------------------------------------------- */
    /* Finding the bag */
    /* ---------------------------------------------------------------- */

    /**
     * The current bag, created on demand.
     *
     * A signed-in customer always gets their own bag; a guest gets the
     * one their session token points at.
     */
    public function current(?User $user = null): Cart
    {
        $cart = $this->find($user);

        if ($cart !== null) {
            return $cart;
        }

        if ($user !== null) {
            return Cart::create([
                'user_id' => $user->getKey(),
                'last_activity_at' => now(),
            ]);
        }

        $token = (string) Str::uuid();
        $this->remember($token);

        return Cart::create([
            'token' => $token,
            'last_activity_at' => now(),
        ]);
    }

    /** The current bag, or null when none exists yet. */
    public function find(?User $user = null): ?Cart
    {
        if ($user !== null) {
            return Cart::query()
                ->with($this->eagerLoads())
                ->firstWhere('user_id', $user->getKey());
        }

        $token = $this->session->get(self::SESSION_KEY);

        // The session is the fast path; the cookie is the cold start.
        // Read in that order so the usual request costs nothing extra.
        $fromCookie = ! is_string($token) || $token === '';

        if ($fromCookie) {
            $token = $this->request->cookie(self::COOKIE_KEY);
        }

        if (! is_string($token) || $token === '') {
            return null;
        }

        $cart = Cart::query()
            ->with($this->eagerLoads())
            ->firstWhere('token', $token);

        // The remembered bag still exists: seat its token back in the
        // session, so the rest of this request and the next one take the
        // fast path, and push the cookie's own expiry out. A token whose
        // row has been pruned is left alone — re-seating a dead one
        // would hand every later request a bag that cannot be found.
        if ($cart !== null && $fromCookie) {
            $this->remember($token);
        }

        return $cart;
    }

    /* ---------------------------------------------------------------- */
    /* Changing the bag */
    /* ---------------------------------------------------------------- */

    /**
     * Puts a size in the bag, or raises its quantity if already there.
     *
     * Boxed and bare are kept apart: adding the boxed 100 ml does not
     * touch the bare 100 ml line already in the bag.
     *
     * @throws CartException when the shop cannot supply it
     */
    public function add(
        Cart $cart,
        ProductVariant $variant,
        int $quantity = 1,
        bool $withBox = false,
    ): CartItem {
        $this->assertPurchasable($variant, $withBox);

        return DB::transaction(function () use ($cart, $variant, $quantity, $withBox): CartItem {
            $item = $cart->items()->firstOrNew([
                'product_variant_id' => $variant->getKey(),
                'with_box' => $withBox,
            ]);

            $wanted = min(
                ($item->quantity ?? 0) + $quantity,
                self::MAX_PER_LINE,
            );

            $item->quantity = $this->clampToStock($variant, $wanted);
            $item->save();

            $cart->forceFill(['last_activity_at' => now()])->save();

            return $item;
        });
    }

    /** Sets a line's quantity outright; zero removes the line. */
    public function updateQuantity(Cart $cart, CartItem $item, int $quantity): void
    {
        if ($quantity < 1) {
            $this->remove($cart, $item);

            return;
        }

        $this->assertPurchasable($item->variant, $item->with_box);

        $item->quantity = $this->clampToStock(
            $item->variant,
            min($quantity, self::MAX_PER_LINE),
        );
        $item->save();

        $cart->forceFill(['last_activity_at' => now()])->save();
    }

    public function remove(Cart $cart, CartItem $item): void
    {
        $item->delete();

        $cart->forceFill(['last_activity_at' => now()])->save();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();

        $cart->forceFill(['last_activity_at' => now()])->save();
    }

    public function setGovernorate(Cart $cart, ?Governorate $governorate): void
    {
        $cart->forceFill([
            'governorate_id' => $governorate?->getKey(),
            'last_activity_at' => now(),
        ])->save();
    }

    /**
     * Brings every line back within what is actually on the shelf.
     *
     * Called before showing the bag, so a customer is told about a
     * shortage while browsing rather than at the payment step.
     *
     * @return list<string> the names of the lines that changed
     */
    public function reconcile(Cart $cart): array
    {
        $changed = [];

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $name = (string) $variant->product->name;

            if (! $variant->is_active || ! $variant->product->is_active) {
                $item->delete();
                $changed[] = $name;

                continue;
            }

            // The box stopped being offered in this size while the bag
            // sat. Nothing honest can be done with the line — charging
            // the bare price would change what the customer chose.
            if ($item->with_box && ! $variant->hasBox()) {
                $item->delete();
                $changed[] = $name;

                continue;
            }

            $available = $item->availableQuantity();

            if ($available === null || $available >= $item->quantity) {
                continue;
            }

            if ($available === 0) {
                $item->delete();
            } else {
                $item->quantity = $available;
                $item->save();
            }

            $changed[] = $name;
        }

        if ($changed !== []) {
            $cart->load($this->eagerLoads());
        }

        return $changed;
    }

    /**
     * Folds a guest bag into the customer's own on sign-in.
     *
     * Quantities are added together, then clamped, so nothing a visitor
     * chose before signing in is silently lost.
     */
    public function mergeGuestCartInto(User $user): void
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            $token = $this->request->cookie(self::COOKIE_KEY);
        }

        if (! is_string($token) || $token === '') {
            return;
        }

        $guest = Cart::query()->with('items')->firstWhere('token', $token);

        if ($guest === null) {
            return;
        }

        // Both copies of the token go, not just the session's: the
        // cookie outlives the session by design, and left behind it
        // would point a signed-out visitor at a bag that is now the
        // customer's own.
        $this->forget();

        $own = Cart::query()->firstWhere('user_id', $user->getKey());

        // No bag of their own: adopt the guest bag wholesale.
        if ($own === null) {
            $guest->forceFill([
                'user_id' => $user->getKey(),
                'token' => null,
                'last_activity_at' => now(),
            ])->save();

            return;
        }

        DB::transaction(function () use ($guest, $own): void {
            foreach ($guest->items as $item) {
                $existing = $own->items()->firstOrNew([
                    'product_variant_id' => $item->product_variant_id,
                    'with_box' => $item->with_box,
                ]);

                $existing->quantity = min(
                    ($existing->quantity ?? 0) + $item->quantity,
                    self::MAX_PER_LINE,
                );
                $existing->save();
            }

            $own->forceFill(['last_activity_at' => now()])->save();
            $guest->delete();
        });
    }

    /* ---------------------------------------------------------------- */

    /** Writes the bag's token where both the session and a cold start find it. */
    private function remember(string $token): void
    {
        $this->session->put(self::SESSION_KEY, $token);

        // Queued rather than attached: a service has no response to put
        // a cookie on, and `AddQueuedCookiesToResponse` is already in
        // the web group for exactly this.
        Cookie::queue(self::COOKIE_KEY, $token, self::COOKIE_DAYS * 24 * 60);
    }

    private function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);

        Cookie::queue(Cookie::forget(self::COOKIE_KEY));
    }

    /** @throws CartException */
    private function assertPurchasable(ProductVariant $variant, bool $withBox = false): void
    {
        $variant->loadMissing('product');

        if (! $variant->is_active || ! $variant->product->is_active) {
            throw CartException::unavailable();
        }

        // A box can be withdrawn between the page being rendered and the
        // form being posted, and the request is forgeable regardless.
        if ($withBox && ! $variant->hasBox()) {
            throw CartException::boxUnavailable((string) $variant->product->name);
        }

        if (! $variant->isInStock()) {
            throw CartException::outOfStock((string) $variant->product->name);
        }
    }

    /** @throws CartException */
    private function clampToStock(ProductVariant $variant, int $quantity): int
    {
        if ($variant->allow_backorder) {
            return $quantity;
        }

        if ($variant->stock_quantity < 1) {
            throw CartException::outOfStock((string) $variant->product->name);
        }

        return min($quantity, $variant->stock_quantity);
    }

    /** @return list<string> */
    private function eagerLoads(): array
    {
        return [
            'governorate',
            'items.variant.product.media',
        ];
    }
}
