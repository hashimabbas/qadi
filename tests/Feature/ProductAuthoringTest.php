<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Gender;
use App\Enums\NoteLayer;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\FragranceFamily;
use App\Models\FragranceNote;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Exercises the admin forms the way a member of staff uses them: filling
 * in bilingual copy, building a pyramid and adding bottle sizes, then
 * checking what actually landed in the database.
 */
class ProductAuthoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin);
    }

    public function test_a_fragrance_can_be_created_with_both_languages_a_pyramid_and_sizes(): void
    {
        $family = FragranceFamily::factory()->create();
        $occasion = Occasion::factory()->create();
        $bergamot = FragranceNote::factory()->create();
        $oud = FragranceNote::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => ['ar' => 'عود رويال', 'en' => 'Oud Royale'],
                'tagline' => ['ar' => 'خالد وكثيف', 'en' => 'Timeless and intense'],
                'fragrance_family_id' => $family->id,
                'gender' => Gender::Unisex->value,
                'occasions' => [$occasion->id],
                'is_active' => true,
                'noteAssignments' => [
                    ['fragrance_note_id' => $bergamot->id, 'layer' => NoteLayer::Top->value],
                    ['fragrance_note_id' => $oud->id, 'layer' => NoteLayer::Base->value],
                ],
                'variants' => [
                    [
                        'size_ml' => 50,
                        'sku' => 'QD-OR-050',
                        'price' => 2400,
                        'stock_quantity' => 10,
                        'low_stock_threshold' => 5,
                        'is_default' => true,
                        'is_active' => true,
                    ],
                    [
                        'size_ml' => 100,
                        'sku' => 'QD-OR-100',
                        'price' => 3200,
                        'compare_at_price' => 3800,
                        'stock_quantity' => 4,
                        'low_stock_threshold' => 5,
                        'is_active' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->firstOrFail();

        // Bilingual copy round-trips through the JSON columns.
        $this->assertSame('عود رويال', $product->getTranslation('name', 'ar'));
        $this->assertSame('Oud Royale', $product->getTranslation('name', 'en'));

        // The slug was derived from the English name by the model.
        $this->assertSame('oud-royale', $product->slug);

        $this->assertSame($family->id, $product->fragrance_family_id);
        $this->assertSame(Gender::Unisex, $product->gender);
        $this->assertTrue($product->occasions->contains($occasion));

        // The pyramid landed in the right tiers.
        $pyramid = $product->load(['topNotes', 'heartNotes', 'baseNotes'])->pyramid();
        $this->assertSame(['top', 'base'], array_keys($pyramid));
        $this->assertTrue($pyramid['top']->contains($bergamot));
        $this->assertTrue($pyramid['base']->contains($oud));

        // Two buyable sizes, correctly priced.
        $this->assertCount(2, $product->variants);
        $this->assertSame('2400.00', $product->lowestPrice());
        $this->assertSame('QD-OR-050', $product->defaultVariant()->sku);

        $large = $product->variants->firstWhere('size_ml', 100);
        $this->assertTrue($large->isOnSale());
        $this->assertSame(16, $large->discountPercentage());
        $this->assertTrue($large->isLowStock());
    }

    /**
     * The gift box is priced per size and is optional per size: one
     * bottle may be sold boxed while another of the same fragrance is
     * not. The boxed price must also beat the bare one, or the choice
     * offered on the storefront makes no sense.
     */
    public function test_a_size_can_be_given_a_gift_box_price(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => ['ar' => 'عود رويال', 'en' => 'Oud Royale'],
                'gender' => Gender::Unisex->value,
                'variants' => [
                    [
                        'size_ml' => 50,
                        'sku' => 'QD-OR-050',
                        'price' => 2400,
                        'box_price' => 2750,
                        'stock_quantity' => 10,
                        'low_stock_threshold' => 5,
                        'is_default' => true,
                        'is_active' => true,
                    ],
                    [
                        'size_ml' => 100,
                        'sku' => 'QD-OR-100',
                        'price' => 3200,
                        'stock_quantity' => 4,
                        'low_stock_threshold' => 5,
                        'is_active' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->firstOrFail();

        $boxed = $product->variants->firstWhere('size_ml', 50);
        $this->assertTrue($boxed->hasBox());
        $this->assertSame('2750.00', $boxed->priceFor(withBox: true));
        $this->assertSame('2400.00', $boxed->priceFor(withBox: false));
        $this->assertSame(350.0, $boxed->boxSurcharge());

        $bare = $product->variants->firstWhere('size_ml', 100);
        $this->assertFalse($bare->hasBox());
        $this->assertNull($bare->boxSurcharge());
        // Asking for a box it has not got falls back to the bare price;
        // refusing the sale is CartService's job, not the model's.
        $this->assertSame('3200.00', $bare->priceFor(withBox: true));
    }

    public function test_a_gift_box_cannot_cost_less_than_the_bare_bottle(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => ['ar' => 'عود رويال', 'en' => 'Oud Royale'],
                'gender' => Gender::Unisex->value,
                'variants' => [
                    [
                        'size_ml' => 50,
                        'sku' => 'QD-OR-050',
                        'price' => 2400,
                        'box_price' => 2000,
                        'stock_quantity' => 10,
                        'low_stock_threshold' => 5,
                        'is_active' => true,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['variants.0.box_price']);
    }

    public function test_a_fragrance_cannot_be_saved_without_a_size(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => ['ar' => 'بلا حجم'],
                'variants' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['variants']);
    }

    public function test_two_sizes_cannot_share_a_sku(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => ['ar' => 'مكرر', 'en' => 'Duplicate'],
                'variants' => [
                    ['size_ml' => 50, 'sku' => 'QD-DUP', 'price' => 100, 'stock_quantity' => 1, 'low_stock_threshold' => 5],
                    ['size_ml' => 100, 'sku' => 'QD-DUP', 'price' => 200, 'stock_quantity' => 1, 'low_stock_threshold' => 5],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['variants']);

        // Nothing may be left behind by a rejected submission.
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, ProductVariant::query()->count());
    }

    public function test_editing_a_fragrance_keeps_its_published_slug(): void
    {
        $product = Product::factory()
            ->for(FragranceFamily::factory(), 'family')
            ->withVariant()
            ->create(['slug' => 'original-slug']);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name' => ['en' => 'A Completely New Name', 'ar' => 'اسم جديد']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('original-slug', $product->refresh()->slug);
        $this->assertSame('A Completely New Name', $product->getTranslation('name', 'en'));
    }
}
