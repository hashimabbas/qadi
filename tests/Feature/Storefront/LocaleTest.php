<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The storefront in two languages.
 *
 * Arabic is the shop's own language and sits at the root; English is the
 * translation and lives under `/en`. The language is in the URL and
 * nowhere else, so a page can be shared, bookmarked and indexed in the
 * language it was read in.
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_root_is_arabic_and_the_en_prefix_is_english(): void
    {
        $this->get('/')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('locale.current', 'ar')
                ->where('locale.direction', 'rtl')
                ->where('locale.prefix', '')
                ->where('translations.nav.shop', 'المتجر'),
        );

        $this->get('/en')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('locale.current', 'en')
                ->where('locale.direction', 'ltr')
                ->where('locale.prefix', '/en')
                ->where('translations.nav.shop', 'Shop'),
        );
    }

    /**
     * The document's own attributes, not just the props: the Arabic font
     * stack hangs off `:lang(ar)` and the whole layout off `dir`.
     */
    public function test_the_document_carries_the_language_and_direction(): void
    {
        $this->get('/')
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false);

        $this->get('/en')
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false);
    }

    public function test_every_storefront_page_answers_in_both_languages(): void
    {
        $product = Product::factory()->create(['slug' => 'oud-royale']);
        ProductVariant::factory()->for($product)->create(['is_active' => true]);

        foreach (['/shop', '/products/oud-royale', '/cart'] as $path) {
            $this->get($path)->assertOk();
            $this->get('/en'.$path)->assertOk();
        }
    }

    /** A server-side message follows the page it was triggered from. */
    public function test_a_flash_message_speaks_the_page_s_language(): void
    {
        $variant = ProductVariant::factory()
            ->for(Product::factory())
            ->create(['stock_quantity' => 5, 'is_active' => true]);

        $this->post('/cart', ['variant' => $variant->id]);
        $arabic = $this->get('/cart')->viewData('page')['flash']['toast']['message'] ?? null;

        $this->post('/en/cart', ['variant' => $variant->id]);
        $english = $this->get('/en/cart')->viewData('page')['flash']['toast']['message'] ?? null;

        $this->assertSame('أُضيف إلى حقيبتك.', $arabic);
        $this->assertSame('Added to your bag.', $english);
    }

    /**
     * A redirect must not drop an English reader back into Arabic, which
     * is what `route('cart')` on its own would do: the English routes
     * carry their own names.
     */
    public function test_a_redirect_keeps_the_reader_in_their_language(): void
    {
        $this->get('/en/checkout')->assertRedirect('/en/cart');
        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_an_order_remembers_the_language_it_was_placed_in(): void
    {
        $variant = ProductVariant::factory()
            ->for(Product::factory())
            ->create(['stock_quantity' => 5, 'is_active' => true]);

        Governorate::factory()->create(['code' => 'cairo', 'is_active' => true]);

        $this->post('/en/cart', ['variant' => $variant->id]);
        $response = $this->post('/en/checkout', [
            'customer_name' => 'Hasan Ali',
            'customer_phone' => '01012345678',
            'governorate' => 'cairo',
            'city' => 'Nasr City',
            'street' => '14 El Nasr Street',
            'payment_method' => 'cash_on_delivery',
            'accept_terms' => true,
        ]);

        $order = Order::query()->firstOrFail();

        $this->assertSame('en', $order->locale);

        // And it sent them to the English confirmation, not the Arabic
        // one — `route('orders.show')` alone would have done the latter.
        $response->assertRedirect(
            "/en/orders/{$order->number}?t={$order->token}",
        );
    }
}
