<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A customer with something in their bag can see how to pay for it.
 *
 * The bag used to have one route: a glyph in the top corner of the page.
 * Every test passed, because `cartCount` was shared and the badge was
 * drawn — and none of them asked whether a page ever *said* what to do
 * next. That is `CLAUDE.md` rule 8 one step further out: a route can
 * resolve, and a link to it can sit in the markup, and the customer can
 * still have no way to find either.
 *
 * Inertia renders on the server here, so what the first paint shows is
 * in the HTML. These tests need the SSR process running — see
 * `CLAUDE.md`. They also go through `rendered()` rather than `assertSee`,
 * for the reason written on it.
 */
class BagRouteTest extends TestCase
{
    use RefreshDatabase;

    private function variant(): ProductVariant
    {
        $product = Product::factory()->create(['slug' => 'oud-royale']);

        return ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => 2000,
            'stock_quantity' => 10,
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    /** The pages a customer browses from. The bag itself is the destination. */
    public function test_a_filled_bag_is_announced_on_the_pages_that_lead_to_it(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id, 'quantity' => 2]);

        foreach (['/', '/shop', '/products/oud-royale'] as $path) {
            foreach (['en' => $path, 'ar' => '/ar'.rtrim($path, '/')] as $locale => $localised) {
                $html = $this->rendered($this->get($localised)->assertOk());

                // The control that continues the order, in the language
                // being read — which is also what proves the line
                // rendered at all, since both halves of it come from the
                // same component.
                $this->assertStringContainsString(
                    __('storefront.cart.go_to_bag', [], $locale),
                    $html,
                    "No way to the bag from {$localised}",
                );

                // The sentence, not merely a link: an href to /cart was
                // always in the header. What was missing was the page
                // saying the bag is holding something.
                //
                // English only, deliberately. `cart.in_bag` is counted by
                // `resources/js/lib/i18n.ts`, whose four Arabic forms run
                // 1 / 2 / 3-10 / 11+, while PHP's own selector reads the
                // same four as 0 / 1 / 2 / 3-10 — so `trans_choice` picks
                // a different form from the one on screen. Harmless in
                // production, where nothing but React reads these keys,
                // and fatal to a test. See `docs/TRAPS.md`.
                if ($locale === 'en') {
                    $this->assertStringContainsString(
                        '2 bottles in your cart',
                        $html,
                        "No bag line on {$localised}",
                    );
                }
            }
        }
    }

    /** An empty bag says nothing: a standing invitation to nothing is noise. */
    public function test_an_empty_bag_is_not_announced(): void
    {
        $this->variant();

        foreach (['/', '/shop', '/products/oud-royale'] as $path) {
            $this->assertStringNotContainsString(
                __('storefront.cart.go_to_bag', [], 'en'),
                $this->rendered($this->get($path)->assertOk()),
                "An empty bag was advertised on {$path}",
            );
        }
    }

    /**
     * Bag, details, confirmation — named on all three screens, so a
     * first-time customer can see the end of the process from the start
     * of it, and knows when they have reached it.
     */
    public function test_the_three_steps_are_named_on_every_screen_of_the_order(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        foreach (['/cart', '/checkout'] as $path) {
            $html = $this->rendered($this->get($path)->assertOk());

            foreach (['bag', 'details', 'confirm'] as $step) {
                $this->assertStringContainsString(
                    __("storefront.steps.{$step}", [], 'en'),
                    $html,
                    "Step [{$step}] is not named on {$path}",
                );
            }
        }
    }

    /**
     * The cart in the header says the word, not only the glyph.
     *
     * An icon asks the customer to recognise it. The client's own report
     * was that buyers did not know the order continues from up there, so
     * once the cart holds something the pill is labelled — and the label
     * is a translated string, which is the part a rebuild can silently
     * drop.
     */
    public function test_the_header_names_the_cart_once_it_holds_something(): void
    {
        $variant = $this->variant();

        $this->post('/cart', ['variant' => $variant->id]);

        $this->assertStringContainsString(
            __('storefront.nav.cart', [], 'en'),
            $this->rendered($this->get('/shop')->assertOk()),
            'The header pill is still a bare glyph with a number on it.',
        );
    }

    /**
     * Adding a bottle says what to do next, and hands over the door.
     *
     * The toast used to read "Added to your bag." and stop there, which
     * names what happened and not what the customer must now do. The
     * action is a link to the cart in the page's own language — an
     * Arabic reader sent to `/cart` would be dropped back into English.
     */
    public function test_adding_a_bottle_tells_the_customer_where_the_order_continues(): void
    {
        $variant = $this->variant();

        foreach ([['en', '/cart', '/cart'], ['ar', '/ar/cart', '/ar/cart']] as [$locale, $post, $href]) {
            $this->post($post, ['variant' => $variant->id]);

            $toast = $this->get($href)->viewData('page')['flash']['toast'] ?? [];

            $this->assertSame(__('cart.added', [], $locale), $toast['message'] ?? null);
            $this->assertSame(__('storefront.cart.open_cart', [], $locale), $toast['action']['label'] ?? null);
            // An absolute URL, which is what `Locale::route()` builds;
            // the path is the part that decides which language the
            // customer lands in.
            $this->assertStringEndsWith($href, (string) ($toast['action']['href'] ?? ''));
        }
    }

    /** The steps are not drawn over an empty bag — there is no order in it. */
    public function test_an_empty_bag_shows_no_progress(): void
    {
        $this->assertStringNotContainsString(
            __('storefront.steps.label', [], 'en'),
            $this->rendered($this->get('/cart')->assertOk()),
        );
    }
}
