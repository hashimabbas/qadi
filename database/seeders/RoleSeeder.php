<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PanelArea;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The back-office permissions and the three roles the shop ships with.
 *
 * Access to the panel is granted by permission (see
 * User::hasBackOfficeAccess), so these rows must exist before anyone can
 * sign in to it — which is why this is in DatabaseSeeder and not in the
 * demo seeders.
 *
 * It grants a role its defaults **only while that role has no permissions
 * at all** — a role nobody has configured yet. Run again on a live shop
 * it adds any permission the application has learned since and leaves
 * every grant the client has made alone: `sync` on every run would
 * quietly undo an afternoon of somebody deciding who does what.
 *
 * "Has none yet" and not "is new": this shop's roles were created before
 * there were permissions to hold, so on the live database all three sat
 * there empty. Seeding only brand-new roles would have left `admin` and
 * `staff` with nothing to open and no sign of why — which is what it did
 * do, on MySQL, before this line was written the other way round.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PanelArea::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::defaults() as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            if ($role->permissions()->exists()) {
                continue;
            }

            $role->syncPermissions($permissions);
        }

        // Spatie caches the whole table; without this the seeder's own
        // process keeps answering from the picture it had before.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * What each shipped role may reach, the first time it is created.
     *
     * - **super-admin** is the owner. The grants are a record of intent:
     *   Gate::before lets this role past every check regardless, so that
     *   a screen added later is never one the owner is locked out of.
     * - **admin** is a manager: the whole shop except who may run it.
     *   Writing roles is writing one's own reach, so it stays above.
     * - **staff** work the queues — orders and enquiries — and read the
     *   catalogue without editing it. Deliberately no payment settings:
     *   that screen holds the bank account customers transfer to.
     *
     * @return array<string, list<string>>
     */
    private static function defaults(): array
    {
        $all = PanelArea::allPermissions();

        return [
            User::SUPER_ADMIN_ROLE => $all,

            'admin' => array_values(array_diff($all, PanelArea::Roles->permissions())),

            'staff' => [
                PanelArea::Orders->viewPermission(),
                PanelArea::Orders->managePermission(),
                PanelArea::Messages->viewPermission(),
                PanelArea::Messages->managePermission(),
                PanelArea::Fragrances->viewPermission(),
                PanelArea::Families->viewPermission(),
                PanelArea::Notes->viewPermission(),
                PanelArea::Occasions->viewPermission(),
                PanelArea::Destinations->viewPermission(),
            ],
        ];
    }
}
