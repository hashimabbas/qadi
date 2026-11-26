<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_shows_featured_fragrances_only(): void
    {
        $featured = Product::factory()->featured()->withVariant()->create();
        Product::factory()->withVariant()->create();

        $this->get('/')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('welcome')
                ->has('featured.data', 1)
                ->where('featured.data.0.slug', $featured->slug),
        );
    }

    public function test_a_featured_draft_does_not_reach_the_home_page(): void
    {
        Product::factory()->featured()->draft()->withVariant()->create();

        $this->get('/')->assertInertia(
            fn (AssertableInertia $page) => $page->has('featured.data', 0),
        );
    }

    public function test_the_home_page_renders_with_an_empty_catalogue(): void
    {
        $this->get('/')
            ->assertSuccessful()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('featured.data', 0));
    }
}
