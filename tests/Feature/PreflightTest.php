<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The check that is run on the host, where nobody is reading the code.
 *
 * Each case here is something that has actually gone out: a `public/hot`
 * left in an upload, which makes every page ask the uploader's laptop for
 * its CSS and renders a blank shop at HTTP 200; and a destination switched
 * on before it was priced, which is free delivery to another country
 * decided by nobody.
 */
class PreflightTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The branding check asks the site for its icons. Nothing here is
        // about whether a network call works, so answer them all.
        Http::fake(['*' => Http::response('', 200)]);
    }

    protected function tearDown(): void
    {
        File::delete(public_path('hot'));

        parent::tearDown();
    }

    /** An account that can reach `/admin`, so that check stops failing. */
    private function admin(): void
    {
        Role::findOrCreate('super-admin', 'web');
        User::factory()->create()->assignRole('super-admin');
    }

    /** The blank-shop trap. Nothing else in the suite can see it. */
    public function test_a_vite_hot_file_fails_the_check(): void
    {
        File::put(public_path('hot'), 'http://[::1]:5173');

        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('public/hot')
            ->assertFailed();
    }

    public function test_a_destination_listed_at_no_charge_fails_the_check(): void
    {
        Governorate::factory()->country()->create([
            'code' => 'sudan',
            'shipping_fee' => 0,
            'is_active' => true,
        ]);

        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('sudan')
            ->assertFailed();
    }

    /**
     * The icons are checked over HTTP, not on disk.
     *
     * A shared host serves `public_html` while the app's own `public/`
     * sits elsewhere, so a disk check failed a site that was serving its
     * favicon perfectly — which is what the client's first deploy
     * reported.
     */
    public function test_an_icon_the_site_will_not_serve_fails_the_check(): void
    {
        // Everything else in order, so the 404 is the only thing left to
        // fail on. A long message wraps inside the table's column, which
        // is why the assertion is on the outcome and the row's name.
        $this->admin();
        Http::fake(['*favicon.svg' => Http::response('', 404), '*' => Http::response('', 200)]);

        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('branding')
            ->assertFailed();
    }

    /**
     * A picture is checked by fetching it, not by trusting the link.
     *
     * `public/storage` can be a perfectly good symlink while every bottle
     * answers 404, because the host serves `public_html` and the link was
     * made in the app's own `public/`. Only the URL knows.
     */
    public function test_a_picture_the_site_will_not_serve_fails_the_check(): void
    {
        $this->admin();

        $product = Product::factory()->create();
        $product->addMedia(UploadedFile::fake()->image('bottle.png', 40, 40))
            ->preservingOriginal()
            ->toMediaCollection('gallery');

        Http::fake(['*storage*' => Http::response('', 404), '*' => Http::response('', 200)]);

        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('pictures')
            ->assertFailed();
    }

    /** A shop with no admin account is a shop nobody can run. */
    public function test_an_unreachable_admin_panel_fails_the_check(): void
    {
        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('admin account')
            ->assertFailed();
    }
}
