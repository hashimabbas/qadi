<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Cookie as ResponseCookie;
use Tests\TestCase;

/**
 * A bag outlives the session that filled it.
 *
 * The bag's token lived only in the session, and `SESSION_LIFETIME` is
 * 120 minutes: a guest who closed the tab and came back the next evening
 * found an empty bag while their `carts` row was still in the database.
 * Nothing failed and nothing was logged — the shop simply forgot a
 * customer who had already chosen what they wanted.
 *
 * `flushSession()` between two requests is what a closed browser or an
 * expired session amounts to. The token handed back is the plain one off
 * the row, because the test client encrypts the cookies it is given — the
 * encrypted value read off a response would be encrypted a second time
 * and arrive as nonsense. That the response sets the cookie at all is
 * asserted on its own.
 */
class CartMemoryTest extends TestCase
{
    use RefreshDatabase;

    private const COOKIE = 'bag_token';

    private function variant(int $stock = 10): ProductVariant
    {
        $product = Product::factory()->create();

        return ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => 1800,
            'stock_quantity' => $stock,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    private function assertRemembersTheBag(TestResponse $response): void
    {
        $cookie = collect($response->headers->getCookies())
            ->first(fn (ResponseCookie $cookie): bool => $cookie->getName() === self::COOKIE);

        $this->assertNotNull($cookie, 'The bag set no cookie to be found again by.');
        $this->assertNotSame('', (string) $cookie->getValue());

        // Well past the session's 120 minutes, which is the whole point.
        $this->assertGreaterThan(
            now()->addDays(30)->getTimestamp(),
            $cookie->getExpiresTime(),
        );
    }

    public function test_a_bag_is_remembered_after_the_session_is_gone(): void
    {
        $variant = $this->variant();

        $this->assertRemembersTheBag(
            $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]),
        );

        $token = (string) Cart::query()->sole()->token;

        // The tab closed, the session expired, the row stayed.
        $this->flushSession();

        $this->withCookie(self::COOKIE, $token)
            ->get('/cart')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('cart.totalQuantity', 2)
                ->where('cart.items.0.product.name', (string) $variant->product->name));

        // One bag, not a second one created beside the remembered row.
        $this->assertSame(1, Cart::query()->count());
    }

    /**
     * The badge in the header has to agree with the bag.
     *
     * It is shared through `HandleInertiaRequests` and calls `find()`
     * rather than `current()`, so it is the one reader of a bag that
     * does not go through a cart route at all.
     */
    public function test_the_header_count_is_remembered_too(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 3]);

        $token = (string) Cart::query()->sole()->token;

        $this->flushSession();

        $this->withCookie(self::COOKIE, $token)
            ->get('/shop')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('cartCount', 3));
    }

    /**
     * A token whose bag has been deleted is ignored rather than adopted.
     *
     * Seating a dead token back in the session would hand every later
     * request a bag that cannot be found, and `current()` would create a
     * second row while the first token still sat in the cookie.
     */
    public function test_a_cookie_pointing_at_nothing_is_harmless(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        $token = (string) Cart::query()->sole()->token;

        Cart::query()->delete();
        $this->flushSession();

        $this->withCookie(self::COOKIE, $token)
            ->get('/cart')
            ->assertSuccessful()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('cart.items', []));
    }

    /**
     * Signing in takes the cookie with it.
     *
     * The guest bag is merged into the customer's own, so the token now
     * points at a bag that belongs to somebody; left in the browser it
     * would be a second claim on it. Read off the cookie jar rather than
     * the response: the jar is a singleton the test keeps between
     * requests, so the response carries both this cookie and the one the
     * first request queued.
     */
    public function test_signing_in_clears_the_remembered_guest_bag(): void
    {
        $variant = $this->variant();
        $user = User::factory()->create();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);

        $token = (string) Cart::query()->sole()->token;

        $this->flushSession();

        $this->withCookie(self::COOKIE, $token)
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();

        $this->assertSame('', (string) Cookie::queued(self::COOKIE)?->getValue());

        // Nothing the guest chose was lost on the way in.
        $this->assertSame(
            2,
            Cart::query()->firstWhere('user_id', $user->id)?->totalQuantity(),
        );
    }
}
