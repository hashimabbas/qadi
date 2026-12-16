<?php

namespace App\Models;

use App\Enums\PanelArea;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** The role that answers to nobody. Gate::before lets it past every check. */
    public const SUPER_ADMIN_ROLE = 'super-admin';

    /** The roles the application ships with, in descending order of reach. */
    public const ADMIN_ROLES = [self::SUPER_ADMIN_ROLE, 'admin', 'staff'];

    /**
     * Gate for the Filament panel.
     *
     * The storefront and the back office share one `users` table, so every
     * customer account is a potential admin login. Access is therefore
     * denied by default and granted only through an explicitly assigned
     * role — never inferred from the email address or anything else a
     * visitor can choose for themselves.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin'
            && $this->hasVerifiedEmail()
            && $this->hasBackOfficeAccess();
    }

    /**
     * Whether there is anything in the panel for this account to see.
     *
     * Not a list of role names: staff can write their own roles now, and a
     * role invented in the panel would never appear in a constant here.
     * What admits somebody is holding a permission that opens a screen —
     * so a role stripped of all of them is a role that cannot sign in,
     * which is the only reading of an empty role that does not lie.
     */
    public function hasBackOfficeAccess(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->getAllPermissions()
            ->pluck('name')
            ->intersect(PanelArea::viewPermissions())
            ->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(self::SUPER_ADMIN_ROLE);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
