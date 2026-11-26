<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FragranceFamily;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Panel access is role-based, so the roles must exist first.
        $this->seed(RoleSeeder::class);
    }

    private function admin(string $role = 'super-admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_a_customer_without_a_role_cannot_open_the_panel(): void
    {
        $customer = User::factory()->create();

        $this->assertFalse(
            $customer->canAccessPanel(Filament::getPanel('admin')),
        );
    }

    public function test_an_admin_with_an_unverified_email_cannot_open_the_panel(): void
    {
        $user = User::factory()->unverified()->create();
        $user->assignRole('admin');

        $this->assertFalse(
            $user->fresh()->canAccessPanel(Filament::getPanel('admin')),
        );
    }

    public function test_every_admin_role_may_open_the_panel(): void
    {
        foreach (User::ADMIN_ROLES as $role) {
            $this->assertTrue(
                $this->admin($role)->canAccessPanel(Filament::getPanel('admin')),
                "Role [{$role}] should be allowed into the panel.",
            );
        }
    }

    public function test_an_admin_reaches_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertSuccessful();
    }

    /** @return list<array{string}> */
    public static function catalogueScreens(): array
    {
        return [
            ['/admin/products'],
            ['/admin/products/create'],
            ['/admin/fragrance-families'],
            ['/admin/fragrance-families/create'],
            ['/admin/fragrance-notes'],
            ['/admin/occasions'],
            ['/admin/governorates'],
            ['/admin/governorates/create'],
        ];
    }

    #[DataProvider('catalogueScreens')]
    public function test_catalogue_screens_render(string $path): void
    {
        $this->actingAs($this->admin())->get($path)->assertSuccessful();
    }

    public function test_the_edit_screen_renders_for_an_existing_fragrance(): void
    {
        $product = Product::factory()
            ->for(FragranceFamily::factory(), 'family')
            ->create();

        // Products are bound by slug, not id — getRouteKey() reflects
        // the URL the panel actually links to.
        $this->actingAs($this->admin())
            ->get("/admin/products/{$product->getRouteKey()}/edit")
            ->assertSuccessful();
    }
}
