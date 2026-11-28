<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Where the storefront's account icon leaves you.
 *
 * The icon points at Fortify's `/login`, which shipped sending everybody to
 * the starter kit's placeholder dashboard. Staff who sign in there mean to
 * reach the back office, and they are already authenticated for it — the
 * panel rides the same `web` guard — so only the destination needed fixing.
 */
class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The panel gate reads roles; they have to exist before anyone has one.
        $this->seed(RoleSeeder::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminRoles(): array
    {
        return [
            'super-admin' => ['super-admin'],
            'admin' => ['admin'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('adminRoles')]
    public function test_staff_land_in_the_panel_not_on_the_placeholder_dashboard(string $role): void
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/admin');
    }

    public function test_a_customer_still_lands_where_fortify_says(): void
    {
        $customer = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_an_unverified_admin_is_not_sent_to_a_panel_it_cannot_open(): void
    {
        // canAccessPanel() demands a verified address. Sending such a user to
        // /admin would bounce them straight back out again.
        $user = User::factory()->unverified()->create();
        $user->assignRole('super-admin');

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_an_intended_url_still_wins_over_the_panel(): void
    {
        $user = User::factory()->create();
        $user->assignRole('super-admin');

        // A visitor bounced off a page they asked for should get that page
        // back, not our default.
        $this->withSession(['url.intended' => url('/shop')]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(url('/shop'));
    }
}
