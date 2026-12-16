<?php

namespace App\Providers;

use App\Enums\PanelArea;
use App\Listeners\MergeGuestCart;
use App\Models\User;
use App\Policies\RolePolicy;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Registered explicitly: listener auto-discovery is not enabled
        // in this application, so a listener left to be discovered would
        // simply never run.
        Event::listen(Login::class, MergeGuestCart::class);

        $this->configureAuthorization();
    }

    /**
     * The two things permission checks need that are not conventions.
     *
     * Laravel finds App\Policies\ProductPolicy for App\Models\Product on
     * its own; it cannot guess a policy for a model that lives in a
     * package, so the role editor's guard has to be named here or it is
     * never consulted and every role is deletable.
     */
    private function configureAuthorization(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        // The super-admin holds every permission, always. Without this,
        // adding a screen would silently lock the owner out of it until
        // somebody remembered to tick a new box — and the one role that
        // exists never to be locked out is the one that would be.
        //
        // Only the panel's own permission names, deliberately. A blanket
        // `true` would also answer `delete` on the owner's own account and
        // `delete` on the role the seeder needs — the guards in UserPolicy
        // and RolePolicy are not about rank, they are about leaving the
        // shop in a state somebody can still sign in to. `null` falls
        // through, so everything else is judged as normal.
        Gate::before(static fn (User $user, string $ability): ?bool => $user->isSuperAdmin()
            && in_array($ability, PanelArea::allPermissions(), true)
                ? true
                : null);
    }

    /**
     * What `upload_max_filesize` allows, in kilobytes — the number
     * Livewire's validation rule wants.
     */
    private static function uploadCeilingInKilobytes(): int
    {
        $limit = (string) ini_get('upload_max_filesize');
        $number = (int) $limit;

        return match (strtoupper(substr($limit, -1))) {
            'G' => $number * 1024 * 1024,
            'M' => $number * 1024,
            'K' => $number,
            // A plain byte count, which is what php.ini gives when no
            // suffix is written.
            default => (int) ($number / 1024),
        };
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Livewire caps a temporary upload at 12 MB of its own accord, and
        // that cap would quietly become the panel's real one now that no
        // upload field sets a size of its own. Raised to what PHP itself
        // allows, so there is one ceiling to explain rather than two —
        // `upload_max_filesize` in php.ini, 20M on this machine.
        config()->set('livewire.temporary_file_upload.rules', [
            'required',
            'file',
            'max:'.(int) (self::uploadCeilingInKilobytes()),
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
