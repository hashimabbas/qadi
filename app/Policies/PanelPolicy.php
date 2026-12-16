<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PanelArea;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * One rule for every back-office screen: `view` opens it, `manage` changes
 * what is on it.
 *
 * Filament asks the model's policy, not the resource, and it only asks for
 * the actions a policy actually declares — so this lives in a policy and
 * not in a `canViewAny()` on the resource. Overriding that on the resource
 * hides the sidebar entry and leaves the URL open, which is the kind of
 * hole a green suite never shows: the test signs in as a super-admin and
 * every door is open to it. See DECISIONS.md 34.
 */
abstract class PanelPolicy
{
    /** The screen this policy guards. */
    abstract protected function area(): PanelArea;

    public function viewAny(User $user): bool
    {
        return $user->can($this->area()->viewPermission());
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can($this->area()->viewPermission());
    }

    public function create(User $user): bool
    {
        return $user->can($this->area()->managePermission());
    }

    public function update(User $user, Model $record): bool
    {
        return $user->can($this->area()->managePermission());
    }

    public function delete(User $user, Model $record): bool
    {
        return $user->can($this->area()->managePermission());
    }

    public function deleteAny(User $user): bool
    {
        return $user->can($this->area()->managePermission());
    }

    public function reorder(User $user): bool
    {
        return $user->can($this->area()->managePermission());
    }
}
