<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\NoteLayer;
use App\Models\FragranceFamily;
use App\Models\FragranceNote;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_fragrance_renders_with_its_sizes(): void
    {
        $product = Product::factory()->create(['name' => ['en' => 'Oud Royale']]);

        ProductVariant::factory()->for($product)->create([
            'size_ml' => 50, 'price' => 2400, 'stock_quantity' => 5, 'is_default' => true,
        ]);
        ProductVariant::factory()->for($product)->onSale()->create([
            'size_ml' => 100, 'price' => 3200, 'stock_quantity' => 2,
        ]);

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('products/show')
                ->where('product.name', 'Oud Royale')
                ->has('product.variants', 2)
                // Sizes are listed smallest first.
                ->where('product.variants.0.sizeMl', 50)
                ->where('product.variants.0.isDefault', true)
                ->where('product.variants.1.sizeMl', 100)
                ->where('product.variants.1.discountPercentage', 20)
                ->where('product.variants.1.isLowStock', true),
        );
    }

    public function test_the_pyramid_is_ordered_top_heart_base(): void
    {
        $product = Product::factory()->withVariant()->create();

        $base = FragranceNote::factory()->create(['name' => ['en' => 'Oud']]);
        $top = FragranceNote::factory()->create(['name' => ['en' => 'Bergamot']]);
        $heart = FragranceNote::factory()->create(['name' => ['en' => 'Rose']]);

        // Attached out of order on purpose.
        $product->notes()->attach($base, ['layer' => NoteLayer::Base->value]);
        $product->notes()->attach($top, ['layer' => NoteLayer::Top->value]);
        $product->notes()->attach($heart, ['layer' => NoteLayer::Heart->value]);

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('product.pyramid', 3)
                ->where('product.pyramid.0.layer', 'top')
                ->where('product.pyramid.1.layer', 'heart')
                ->where('product.pyramid.2.layer', 'base')
                ->where('product.pyramid.0.notes.0.name', 'Bergamot'),
        );
    }

    public function test_a_note_carries_its_picture_into_the_pyramid(): void
    {
        Storage::fake('public');

        $product = Product::factory()->withVariant()->create();

        $photographed = FragranceNote::factory()->create(['name' => ['en' => 'Damask Rose']]);
        // A real PNG, not a string: the collection rejects anything whose
        // mime type is not an image, which is the point of it.
        $photographed->addMedia(UploadedFile::fake()->image('damask-rose.png', 40, 40))
            ->toMediaCollection('image');

        $bare = FragranceNote::factory()->create(['name' => ['en' => 'Amber']]);

        $product->notes()->attach($photographed, ['layer' => NoteLayer::Heart->value, 'sort_order' => 0]);
        $product->notes()->attach($bare, ['layer' => NoteLayer::Heart->value, 'sort_order' => 1]);

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('product.pyramid.0.notes.0.image.thumb')
                ->has('product.pyramid.0.notes.0.image.card')
                // A note nobody has photographed yet must say so rather
                // than send a URL to a file that is not there: the page
                // draws a lettered medallion for it.
                ->where('product.pyramid.0.notes.1.image', null),
        );
    }

    public function test_a_picture_falls_back_to_the_original_until_its_conversion_exists(): void
    {
        Storage::fake('public');

        $product = Product::factory()->withVariant()->create();
        $product->addMedia(UploadedFile::fake()->image('bottle.png', 80, 80))
            ->toMediaCollection('gallery');

        $media = $product->getFirstMedia('gallery');

        // What a machine with no queue worker looks like: the file is
        // uploaded, the big conversions were never made. The page asked
        // for `full` anyway and rendered a hole where the bottle should
        // be — the first gallery image of oud-royale, found 2026-12-13.
        $media?->forceFill(['generated_conversions' => []])->save();

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('product.gallery.0.full', $media?->getUrl())
                ->where('product.gallery.0.thumb', $media?->getUrl()),
        );
    }

    public function test_a_draft_fragrance_is_not_reachable(): void
    {
        $draft = Product::factory()->draft()->withVariant()->create();

        $this->get("/products/{$draft->slug}")->assertNotFound();
    }

    public function test_a_fragrance_with_no_sizes_is_not_reachable(): void
    {
        $product = Product::factory()->create();

        $this->get("/products/{$product->slug}")->assertNotFound();
    }

    public function test_an_unknown_slug_returns_404(): void
    {
        $this->get('/products/nothing-here')->assertNotFound();
    }

    public function test_related_fragrances_prefer_the_same_family(): void
    {
        $family = FragranceFamily::factory()->create();
        $other = FragranceFamily::factory()->create();

        $product = Product::factory()->withVariant()->create([
            'fragrance_family_id' => $family->id,
        ]);
        $sibling = Product::factory()->withVariant()->create([
            'fragrance_family_id' => $family->id,
        ]);
        Product::factory()->withVariant()->create([
            'fragrance_family_id' => $other->id,
        ]);

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('related.data', 2)
                // Same family first, the rest of the catalogue after.
                ->where('related.data.0.slug', $sibling->slug),
        );
    }

    public function test_the_product_itself_is_never_in_its_own_related_row(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->get("/products/{$product->slug}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('related.data', 0),
        );
    }
}
