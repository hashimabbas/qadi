<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\FragranceNotes\Pages\EditFragranceNote;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\FragranceFamily;
use App\Models\FragranceNote;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Every picture staff upload has to land on a disk a URL can reach.
 *
 * Filament does not ask media-library where files belong. An uploader
 * with no explicit disk takes `filament.default_filesystem_disk`, which
 * is `env('FILESYSTEM_DISK', 'local')` — `storage/app/private`, which
 * nothing serves. Four of the client's images sat there answering 403
 * while the suite stayed green, because the tests that existed asked
 * whether a picture had been attached and never where it went.
 */
class MediaDiskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Both disks are faked. Faking only `public` would let a file
        // written to `local` hit the real filesystem and still look like
        // a pass from the public disk's point of view.
        Storage::fake('public');
        Storage::fake('local');

        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin);
    }

    /**
     * The failing condition reproduced: with `local` as the app's default
     * disk, an upload must still go to `public`.
     */
    public function test_every_product_uploader_stores_on_the_public_disk(): void
    {
        config(['filament.default_filesystem_disk' => 'local']);

        $product = Product::factory()
            ->for(FragranceFamily::factory(), 'family')
            ->withVariant()
            ->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'gallery' => [UploadedFile::fake()->image('bottle.jpg', 80, 100)],
                'box' => [UploadedFile::fake()->image('box.jpg', 80, 100)],
                'extra' => [UploadedFile::fake()->image('cap.jpg', 80, 100)],
                'banner' => [UploadedFile::fake()->image('wide.jpg', 210, 90)],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $media = $product->refresh()->media;

        $this->assertCount(4, $media, 'All four product collections should have taken a file.');

        foreach ($media as $file) {
            $this->assertSame('public', $file->disk, "Collection '{$file->collection_name}' stored on '{$file->disk}'.");
            $this->assertSame('public', $file->conversions_disk, "Conversions for '{$file->collection_name}' stored on '{$file->conversions_disk}'.");
        }
    }

    public function test_a_note_picture_stores_on_the_public_disk(): void
    {
        config(['filament.default_filesystem_disk' => 'local']);

        $note = FragranceNote::factory()->create();

        Livewire::test(EditFragranceNote::class, ['record' => $note->getRouteKey()])
            ->fillForm(['image' => [UploadedFile::fake()->image('rose.png', 60, 60)]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('public', $note->refresh()->getFirstMedia('image')?->disk);
    }

    /**
     * The symptom as a customer met it: a product page whose pictures are
     * on the wrong disk hands the browser URLs nothing will answer.
     */
    public function test_a_stored_picture_is_readable_from_the_public_disk(): void
    {
        config(['filament.default_filesystem_disk' => 'local']);

        $product = Product::factory()
            ->for(FragranceFamily::factory(), 'family')
            ->withVariant()
            ->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['gallery' => [UploadedFile::fake()->image('bottle.jpg', 80, 100)]])
            ->call('save')
            ->assertHasNoFormErrors();

        $media = $product->refresh()->getFirstMedia('gallery');
        $this->assertNotNull($media);

        Storage::disk('public')->assertExists($media->id.'/'.$media->file_name);
        Storage::disk('local')->assertMissing($media->id.'/'.$media->file_name);
    }
}
