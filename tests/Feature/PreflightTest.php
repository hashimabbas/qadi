<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Governorate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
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

    protected function tearDown(): void
    {
        File::delete(public_path('hot'));

        parent::tearDown();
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

    /** A shop with no admin account is a shop nobody can run. */
    public function test_an_unreachable_admin_panel_fails_the_check(): void
    {
        $this->artisan('qadi:preflight')
            ->expectsOutputToContain('admin account')
            ->assertFailed();
    }
}
