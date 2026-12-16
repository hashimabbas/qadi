<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PanelArea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * Who may rewrite what a role means.
 *
 * Granting this is granting everything, since a role editor can write
 * `manage staff accounts` onto its own role. It is therefore seeded to
 * super-admin alone, and the three roles the application ships with
 * cannot be deleted here: `qadi:admin` and RoleSeeder name them, and a
 * role deleted from under them takes the back office with it.
 */
class RolePolicy extends PanelPolicy
{
    protected function area(): PanelArea
    {
        return PanelArea::Roles;
    }

    public function delete(User $user, Model $record): bool
    {
        if (! $record instanceof Role) {
            return false;
        }

        return parent::delete($user, $record)
            && ! in_array($record->name, User::ADMIN_ROLES, true)
            // A role still worn by somebody is somebody's access; deleting
            // it would silently lock them out at their next sign-in.
            && $record->users()->doesntExist();
    }
}
