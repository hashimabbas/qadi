<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\MediaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The wide campaign photograph is actually drawn.
 *
 * It was sent to the browser and declared in `types/catalog.ts` for
 * weeks while no component read it: the client uploaded a banner, the
 * prop arrived, and the page dropped it. A props assertion cannot catch
 * that — the payload was right the whole time. Inertia renders on the
 * server here, so the test can ask for the `<img>` itself.
 *
 * The escaping is what separates the two: in the `data-page` JSON the
 * URL is written `\/storage\/...`, so a `src="/storage/..."` with plain
 * slashes exists only where the markup was really produced.
 */
class ProductBannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function publishedProduct(): Product
    {
        $product = Product::factory()->create(['slug' => 'oud-royale']);
        ProductVariant::factory()->for($product)->create(['is_active' => true]);

        return $product;
    }

    public function test_a_banner_is_rendered_as_an_image_not_merely_sent(): void
    {
        $product = $this->publishedProduct();

        $product->addMedia(UploadedFile::fake()->image('campaign.jpg', 2100, 900))
            ->toMediaCollection('banner');

        $media = $product->refresh()->getFirstMedia('banner');
        $this->assertNotNull($media);

        $src = MediaUrl::for($media, 'full');

        foreach (['/products/oud-royale', '/ar/products/oud-royale'] as $path) {
            $response = $this->get($path);
            $response->assertOk();

            $html = $response->getContent() ?: '';

            $this->assertStringContainsString(
                'src="'.$src.'"',
                $html,
                "The banner reached {$path} as a prop but no <img> was drawn from it.",
            );

            // Dropped from here on purpose: an assertion that the plate
            // is contained rather than covered was written as
            // `assertStringNotContainsString('object-cover')`, and
            // `object-cover` belongs to the related-fragrance cards
            // further down the same page. It passed only because the
            // fixture has no related products with pictures. A whole-page
            // substring cannot ask a question about one element.
            $this->assertStringContainsString('data-banner', $html);
        }
    }

    public function test_a_fragrance_without_a_banner_renders_no_band(): void
    {
        $this->publishedProduct();

        $response = $this->get('/products/oud-royale');

        $response->assertOk();

        // Most fragrances have no banner, and an empty band would be a
        // dark stripe above every one of them.
        //
        // Keyed on `data-banner`, not on a class: this assertion first
        // named `animate-pan`, and when the plate stopped panning the
        // test went on passing while testing nothing at all.
        $this->assertStringNotContainsString(
            'data-banner',
            $response->getContent() ?: '',
        );
    }
}
