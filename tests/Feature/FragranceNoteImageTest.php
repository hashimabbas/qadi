<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\FragranceNotes\Pages\EditFragranceNote;
use App\Models\FragranceNote;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The picture a note carries: staff upload it, swap it, or take it away,
 * and the storefront follows.
 */
class FragranceNoteImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $this->actingAs($admin);
    }

    public function test_staff_can_add_a_picture_to_a_note(): void
    {
        $note = FragranceNote::factory()->create();

        Livewire::test(EditFragranceNote::class, ['record' => $note->getRouteKey()])
            // The field has to be on the form, not merely saveable: a
            // record can be filled by name and pass while the panel shows
            // nothing to upload into.
            ->assertFormFieldExists('image')
            ->fillForm(['image' => [UploadedFile::fake()->image('rose.png', 60, 60)]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($note->refresh()->hasMedia('image'));
        $this->assertNotNull($note->imagePayload());
    }

    public function test_a_picture_is_addressed_relative_to_whatever_host_served_the_page(): void
    {
        $note = FragranceNote::factory()->create();
        $note->addMedia(UploadedFile::fake()->image('rose.png', 60, 60))
            ->toMediaCollection('image');

        $thumb = $note->imagePayload()['thumb'] ?? '';

        // An absolute URL built from APP_URL is cross-origin as soon as the
        // panel is opened on another host — 127.0.0.1 rather than localhost
        // is enough — and the uploader's preview, which fetches the file
        // with XHR, then hangs on "Loading". docs/TRAPS.md has the story.
        $this->assertStringStartsWith('/storage/', $thumb);
        $this->assertStringNotContainsString('://', $thumb);
    }

    public function test_a_large_picture_is_not_turned_away_by_a_size_of_our_own(): void
    {
        $note = FragranceNote::factory()->create();

        // 10 MB, over the 8 MB the panel used to allow. The client asked
        // for that cap gone; what is left is PHP's own
        // `upload_max_filesize`, which no form can argue with.
        $large = UploadedFile::fake()->image('rose.png', 200, 200)->size(10 * 1024);

        Livewire::test(EditFragranceNote::class, ['record' => $note->getRouteKey()])
            ->fillForm(['image' => [$large]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($note->refresh()->hasMedia('image'));
    }

    public function test_a_second_upload_replaces_the_first_rather_than_stacking(): void
    {
        $note = FragranceNote::factory()->create();
        $note->addMedia(UploadedFile::fake()->image('first.png', 60, 60))
            ->toMediaCollection('image');

        Livewire::test(EditFragranceNote::class, ['record' => $note->getRouteKey()])
            ->fillForm(['image' => [UploadedFile::fake()->image('second.png', 60, 60)]])
            ->call('save')
            ->assertHasNoFormErrors();

        // Single-file collection: the old picture goes, so a note never
        // shows one image in the admin and another on the storefront.
        $this->assertCount(1, $note->refresh()->getMedia('image'));
        // Filament stores an upload under a generated name, so the first
        // file is identified by the one it was given here.
        $this->assertNotSame('first.png', $note->getFirstMedia('image')?->file_name);
    }

    public function test_a_picture_can_be_taken_away_again(): void
    {
        $note = FragranceNote::factory()->create();
        $note->addMedia(UploadedFile::fake()->image('rose.png', 60, 60))
            ->toMediaCollection('image');

        Livewire::test(EditFragranceNote::class, ['record' => $note->getRouteKey()])
            ->fillForm(['image' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($note->refresh()->hasMedia('image'));
        $this->assertNull($note->imagePayload());
    }
}
