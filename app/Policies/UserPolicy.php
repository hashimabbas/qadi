<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PanelArea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may touch a staff account.
 *
 * This screen is the one that can hand out the shop, so `manage staff
 * accounts` is not enough on its own: a super-admin's account is out of
 * reach of everyone but another super-admin. Otherwise an account holding
 * only `manage staff accounts` could set the owner's password and sign in
 * as him — a privilege escalation that no permission check would record,
 * because every step of it is permitted.
 */
class UserPolicy extends PanelPolicy
{
    protected function area(): PanelArea
    {
        return PanelArea::Staff;
    }

    public function view(User $user, Model $record): bool
    {
        return parent::view($user, $record) && $this->mayTouch($user, $record);
    }

    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->mayTouch($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        // Deleting yourself locks the panel behind an account that no
        // longer exists, and if you were the only super-admin nobody can
        // let anybody back in without a terminal.
        return $user->isNot($record)
            && parent::delete($user, $record)
            && $this->mayTouch($user, $record);
    }

    /** A super-admin's account answers only to another super-admin. */
    private function mayTouch(User $user, Model $record): bool
    {
        if (! $record instanceof User) {
            return false;
        }

        return ! $record->isSuperAdmin() || $user->isSuperAdmin();
    }
}
