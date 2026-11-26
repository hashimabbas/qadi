<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * The back-office roles. Access to the admin panel is granted by role
 * only (see User::canAccessPanel), so these must exist before anyone can
 * sign in to it.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['super-admin', 'admin', 'staff'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
