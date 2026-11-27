<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\Gender;
use App\Enums\NoteLayer;
use App\Models\FragranceFamily;
use App\Models\FragranceNote;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $attributes */
    private function fragrance(array $attributes = [], float $price = 1000, int $stock = 10): Product
    {
        $product = Product::factory()->create($attributes);

        ProductVariant::factory()->for($product)->create([
            'size_ml' => 50,
            'price' => $price,
            'stock_quantity' => $stock,
            'is_default' => true,
            'is_active' => true,
        ]);

        return $product->refresh();
    }

    public function test_the_shop_lists_published_fragrances(): void
    {
        $live = $this->fragrance(['name' => ['en' => 'Visible One']]);
        Product::factory()->draft()->create(['name' => ['en' => 'Hidden Draft']]);

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('shop/index')
                ->has('products.data', 1)
                ->where('products.data.0.slug', $live->slug)
                ->where('products.data.0.name', 'Visible One'),
        );
    }

    public function test_a_fragrance_with_no_sizes_is_not_listed(): void
    {
        Product::factory()->create(['name' => ['en' => 'No Sizes']]);

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page->has('products.data', 0),
        );
    }

    public function test_it_filters_by_family(): void
    {
        $oriental = FragranceFamily::factory()->create(['slug' => 'oriental']);
        $woody = FragranceFamily::factory()->create(['slug' => 'woody']);

        $wanted = $this->fragrance(['fragrance_family_id' => $oriental->id]);
        $this->fragrance(['fragrance_family_id' => $woody->id]);

        $this->get('/shop?family=oriental')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', $wanted->slug),
        );
    }

    public function test_it_filters_by_gender_and_occasion(): void
    {
        $evening = Occasion::factory()->create(['slug' => 'evening']);

        $wanted = $this->fragrance(['gender' => Gender::Women]);
        $wanted->occasions()->attach($evening);

        $this->fragrance(['gender' => Gender::Men]);

        $this->get('/shop?gender=women&occasion=evening')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', $wanted->slug),
        );
    }

    public function test_it_filters_by_price_range(): void
    {
        $cheap = $this->fragrance(price: 500);
        $this->fragrance(price: 5000);

        $this->get('/shop?max=1000')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', $cheap->slug),
        );
    }

    public function test_it_can_hide_sold_out_fragrances(): void
    {
        $available = $this->fragrance(stock: 5);
        $soldOut = $this->fragrance(stock: 0);

        // Both appear by default: a sold-out fragrance is still browsable.
        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page->has('products.data', 2),
        );

        $this->get('/shop?inStock=1')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', $available->slug),
        );

        $this->assertFalse($soldOut->refresh()->isInStock());
    }

    public function test_search_matches_a_note_as_well_as_a_name(): void
    {
        $rose = FragranceNote::factory()->create(['name' => ['en' => 'Damask Rose']]);

        $withRose = $this->fragrance(['name' => ['en' => 'Midnight Veil']]);
        $withRose->notes()->attach($rose, ['layer' => NoteLayer::Heart->value]);

        $this->fragrance(['name' => ['en' => 'Citrus Dawn']]);

        $this->get('/shop?q=rose')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.slug', $withRose->slug),
        );
    }

    public function test_search_ignores_letter_case(): void
    {
        $product = $this->fragrance(['name' => ['en' => 'Oud Royale']]);

        // Regression guard. MySQL gives JSON columns a binary collation,
        // so a naive LIKE matched 'Oud' but not 'oud' — and SQLite, which
        // this suite runs on, hid that difference entirely.
        foreach (['oud', 'OUD', 'Oud', 'royale'] as $term) {
            $this->get('/shop?q='.$term)->assertInertia(
                fn (AssertableInertia $page) => $page
                    ->has('products.data', 1)
                    ->where('products.data.0.slug', $product->slug),
            );
        }
    }

    public function test_it_sorts_by_price(): void
    {
        $cheap = $this->fragrance(price: 400);
        $dear = $this->fragrance(price: 9000);

        $this->get('/shop?sort=price-asc')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('products.data.0.slug', $cheap->slug),
        );

        $this->get('/shop?sort=price-desc')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('products.data.0.slug', $dear->slug),
        );
    }

    public function test_an_unknown_filter_value_is_rejected(): void
    {
        $this->get('/shop?family=does-not-exist')->assertSessionHasErrors('family');
        $this->get('/shop?sort=sql-injection')->assertSessionHasErrors('sort');
        $this->get('/shop?gender=alien')->assertSessionHasErrors('gender');
    }

    public function test_filter_options_only_offer_families_that_are_in_the_catalogue(): void
    {
        $used = FragranceFamily::factory()->create(['slug' => 'used-family']);
        FragranceFamily::factory()->create(['slug' => 'empty-family']);

        $this->fragrance(['fragrance_family_id' => $used->id]);

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('options.families', 1)
                ->where('options.families.0.slug', 'used-family'),
        );
    }

    public function test_the_catalogue_paginates(): void
    {
        // One more than a page holds, so a second page exists.
        for ($i = 0; $i < 13; $i++) {
            $this->fragrance();
        }

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('products.data', 12)
                ->where('products.meta.total', 13)
                ->where('products.meta.last_page', 2),
        );

        $this->get('/shop?page=2')->assertInertia(
            fn (AssertableInertia $page) => $page->has('products.data', 1),
        );
    }

    public function test_the_pager_links_are_where_the_page_component_reads_them(): void
    {
        $this->fragrance();

        // Regression guard. Laravel puts the numbered page buttons in
        // `meta.links` (an array) while the top-level `links` is an object
        // of first/last/prev/next URLs. Reading the wrong one throws
        // "links.map is not a function" in the browser — which no
        // server-side assertion would otherwise catch.
        $response = $this->get('/shop');

        $products = $response->viewData('page')['props']['products'];

        $this->assertIsList($products['meta']['links']);
        $this->assertArrayHasKey('url', $products['meta']['links'][0]);
        $this->assertArrayHasKey('active', $products['meta']['links'][0]);

        $this->assertSame(
            ['first', 'last', 'prev', 'next'],
            array_keys($products['links']),
        );
    }

    /**
     * A price is formatted for the language being read. Arabic keeps
     * Latin digits and puts the currency after the amount — Egyptian
     * retail convention — and ICU wraps the line in direction marks so a
     * right-to-left paragraph cannot reorder it. The non-breaking space
     * is there so a price never wraps across two lines; assert the real
     * characters rather than a plain space.
     */
    public function test_prices_are_formatted_for_the_locale_being_read(): void
    {
        $this->fragrance(price: 2400);

        $this->get('/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('products.data.0.price.amount', '2400.00')
                ->where(
                    'products.data.0.price.formatted',
                    "\u{200f}2,400\u{a0}\u{62c}.\u{645}.\u{200f}",
                ),
        );

        $this->get('/en/shop')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('products.data.0.price.formatted', "EGP\u{a0}2,400"),
        );
    }
}
