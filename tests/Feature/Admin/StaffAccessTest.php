<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\PanelArea;
use App\Filament\Pages\ShopSettings;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\NeedsAttention;
use App\Filament\Widgets\ShopPulse;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Who gets into which screen.
 *
 * Every other admin test in this suite signs in as a super-admin, which
 * is let past every check in the application — so none of them can tell
 * a guarded screen from an open one. This file is the one that can, and
 * it checks the URL and not the sidebar: hiding a navigation item is
 * presentation, and a staff member who has seen a colleague's screen
 * knows the path.
 */
class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user->fresh();
    }

    public function test_the_seeder_creates_every_permission_the_panel_knows_about(): void
    {
        $this->assertEqualsCanonicalizing(
            PanelArea::allPermissions(),
            Permission::query()->pluck('name')->all(),
        );
    }

    /**
     * The screens each shipped role may open.
     *
     * @return list<array{string, string, bool}>
     */
    public static function screens(): array
    {
        return [
            ['staff', '/admin/orders', true],
            ['staff', '/admin/products', true],
            ['staff', '/admin/products/create', false],
            ['staff', '/admin/shop-settings', false],
            ['staff', '/admin/users', false],
            ['staff', '/admin/roles', false],

            ['admin', '/admin/orders', true],
            ['admin', '/admin/products/create', true],
            ['admin', '/admin/shop-settings', true],
            ['admin', '/admin/users', true],
            ['admin', '/admin/roles', false],

            ['super-admin', '/admin/users', true],
            ['super-admin', '/admin/roles', true],
        ];
    }

    #[DataProvider('screens')]
    public function test_a_role_reaches_exactly_the_screens_it_was_given(string $role, string $path, bool $allowed): void
    {
        $response = $this->actingAs($this->user($role))->get($path);

        $allowed
            ? $response->assertSuccessful()
            : $response->assertForbidden();
    }

    public function test_the_sidebar_agrees_with_the_door(): void
    {
        $this->actingAs($this->user('staff'));

        // Filament asks the resource, the resource asks the policy. If
        // these drifted apart staff would see a link that 403s.
        $this->assertFalse(UserResource::canViewAny());
        $this->assertTrue(OrderResource::canViewAny());
    }

    public function test_the_super_admin_is_past_every_check_even_with_no_permissions(): void
    {
        $owner = $this->user('super-admin');
        Role::findByName('super-admin', 'web')->syncPermissions([]);

        // The point of Gate::before: a screen added tomorrow is never one
        // the owner is locked out of until somebody ticks a new box.
        $this->actingAs($owner->fresh())->get('/admin/roles')->assertSuccessful();
    }

    public function test_a_role_with_nothing_to_open_cannot_sign_in_to_the_panel(): void
    {
        $role = Role::create(['name' => 'nothing', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertFalse($user->fresh()->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_a_role_invented_in_the_panel_opens_what_it_was_given(): void
    {
        $role = Role::create(['name' => 'packer', 'guard_name' => 'web']);
        $role->syncPermissions([PanelArea::Orders->viewPermission()]);

        $packer = $this->user('packer');

        $this->assertTrue($packer->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($packer)->get('/admin/orders')->assertSuccessful();
        $this->actingAs($packer)->get('/admin/products')->assertForbidden();
    }

    public function test_a_staff_account_created_in_the_panel_can_sign_in(): void
    {
        $this->actingAs($this->user('super-admin'));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Hala',
                'email' => 'hala@example.com',
                'password' => 'a-long-enough-password',
                'roles' => [Role::findByName('staff', 'web')->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $hala = User::firstWhere('email', 'hala@example.com');

        $this->assertNotNull($hala);
        // The panel turns away an unverified address and says nothing
        // about why, so an account made here is verified by its maker.
        $this->assertNotNull($hala->email_verified_at);
        $this->assertTrue($hala->hasRole('staff'));
        $this->assertTrue($hala->canAccessPanel(Filament::getPanel('admin')));
        $this->assertTrue(Hash::check('a-long-enough-password', $hala->password));
    }

    public function test_an_empty_password_box_leaves_the_password_alone(): void
    {
        $this->actingAs($this->user('super-admin'));

        $staff = $this->user('staff');
        $before = $staff->password;

        Livewire::test(EditUser::class, ['record' => $staff->getRouteKey()])
            ->fillForm(['name' => 'Renamed', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $staff->refresh();

        $this->assertSame('Renamed', $staff->name);
        $this->assertSame($before, $staff->password);
    }

    public function test_only_a_super_admin_may_touch_a_super_admin(): void
    {
        $manager = $this->user('admin');
        $owner = $this->user('super-admin');

        // `admin` holds `staff.manage`, so without UserPolicy's extra rule
        // it could set the owner's password and sign in as him.
        $this->assertTrue($manager->can('update', $this->user('staff')));
        $this->assertFalse($manager->can('update', $owner));
        $this->assertFalse($manager->can('delete', $owner));
        $this->assertFalse($manager->can('view', $owner));
    }

    public function test_nobody_deletes_their_own_account(): void
    {
        $owner = $this->user('super-admin');

        $this->assertFalse($owner->can('delete', $owner));
    }

    public function test_the_shipped_roles_and_worn_roles_cannot_be_deleted(): void
    {
        $owner = $this->user('super-admin');

        $shipped = Role::findByName('staff', 'web');
        $worn = Role::create(['name' => 'packer', 'guard_name' => 'web']);
        $this->user('packer');
        $spare = Role::create(['name' => 'spare', 'guard_name' => 'web']);

        $this->assertFalse($owner->can('delete', $shipped), 'A shipped role is named by the seeder and the command.');
        $this->assertFalse($owner->can('delete', $worn), 'Deleting a worn role takes somebody\'s access away silently.');
        $this->assertTrue($owner->can('delete', $spare));
    }

    public function test_editing_a_role_changes_what_its_holders_reach(): void
    {
        $staff = $this->user('staff');

        $this->actingAs($staff)->get('/admin/products')->assertSuccessful();

        $this->actingAs($this->user('super-admin'));

        Livewire::test(EditRole::class, ['record' => Role::findByName('staff', 'web')->getRouteKey()])
            ->fillForm([
                'permissions' => [
                    Permission::findByName(PanelArea::Orders->viewPermission(), 'web')->id,
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        // Same account, same session, one screen fewer.
        $this->actingAs($staff->fresh())->get('/admin/products')->assertForbidden();
        $this->actingAs($staff->fresh())->get('/admin/orders')->assertSuccessful();
    }

    /**
     * The upgrade case, which is the live shop's case.
     *
     * This database had `super-admin`, `admin` and `staff` in it long
     * before there was a single permission to hold, so all three sat
     * there empty. A seeder that only fills roles it creates itself
     * leaves `admin` and `staff` with nothing to open — and nothing
     * anywhere says why. Found on MySQL, not here.
     */
    public function test_it_fills_roles_that_were_created_before_permissions_existed(): void
    {
        Role::query()->delete();
        Permission::query()->delete();

        foreach (User::ADMIN_ROLES as $name) {
            Role::create(['name' => $name, 'guard_name' => 'web']);
        }

        $this->seed(RoleSeeder::class);

        $this->assertTrue($this->user('admin')->can(PanelArea::Orders->managePermission()));
        $this->assertTrue($this->user('staff')->can(PanelArea::Orders->viewPermission()));
        $this->assertFalse($this->user('staff')->can(PanelArea::PaymentSettings->viewPermission()));
    }

    public function test_it_leaves_a_role_somebody_has_already_configured_alone(): void
    {
        $staff = Role::findByName('staff', 'web');
        $staff->syncPermissions([PanelArea::Messages->viewPermission()]);

        $this->seed(RoleSeeder::class);

        // One grant is a decision somebody made. Re-seeding must not
        // overrule an afternoon of deciding who does what.
        $this->assertSame(
            [PanelArea::Messages->viewPermission()],
            $staff->fresh()->permissions->pluck('name')->all(),
        );
    }

    /**
     * The dashboard is everybody's landing page, so it is the one screen
     * that is not gated — a role locked out of it would be a role that
     * cannot sign in at all. What is gated is each figure on it, and a
     * widget has no model and therefore no policy of its own.
     */
    public function test_the_order_widgets_are_hidden_from_a_role_that_cannot_open_orders(): void
    {
        $role = Role::create(['name' => 'catalogue-editor', 'guard_name' => 'web']);
        $role->syncPermissions([PanelArea::Fragrances->viewPermission()]);

        $this->actingAs($this->user('catalogue-editor'));

        foreach ([NeedsAttention::class, ShopPulse::class, LatestOrders::class] as $widget) {
            $this->assertFalse($widget::canView(), "[{$widget}] counts orders and must be hidden.");
        }

        $this->actingAs($this->user('staff'));

        foreach ([NeedsAttention::class, ShopPulse::class, LatestOrders::class] as $widget) {
            $this->assertTrue($widget::canView(), "[{$widget}] should be shown to somebody who works orders.");
        }
    }

    public function test_the_payment_settings_cannot_be_saved_without_the_grant(): void
    {
        $role = Role::create(['name' => 'book-keeper', 'guard_name' => 'web']);
        $role->syncPermissions([PanelArea::PaymentSettings->viewPermission()]);

        $this->actingAs($this->user('book-keeper'));

        // The save button is hidden, but a Livewire method is callable by
        // name from the browser — reading the bank account and changing it
        // are two different grants.
        Livewire::test(ShopSettings::class)
            ->call('save')
            ->assertForbidden();
    }
}
