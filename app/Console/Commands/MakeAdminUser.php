<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates or promotes a back-office user.
 *
 * Admin access is role-based and the roles are never granted implicitly,
 * so the first administrator has to be made deliberately — by someone
 * with shell access to the server.
 */
class MakeAdminUser extends Command
{
    protected $signature = 'qadi:admin
                            {--email= : The account email}
                            {--name= : Display name, for a new account}
                            {--password= : Password for a new account; omit it and the command asks, which keeps it out of your shell history}
                            {--role=super-admin : Role to assign}';

    protected $description = 'Create a back-office user, or grant an existing account admin access';

    public function handle(): int
    {
        $role = (string) $this->option('role');

        // Any role in the table, not only the three the shop ships with:
        // staff write their own roles in the panel now, and a `packer`
        // created there would otherwise be unassignable from the one
        // place that works on a host with no panel access left.
        $known = Role::query()->where('guard_name', 'web')->pluck('name')->all();

        if (! in_array($role, $known, true)) {
            $this->error("Unknown role [{$role}]. Expected one of: ".implode(', ', $known));
            $this->line('Run `php artisan db:seed --class=RoleSeeder` if the table is empty.');

            return self::FAILURE;
        }

        $email = (string) ($this->option('email') ?: text(
            label: 'Email address',
            required: true,
        ));

        $user = User::firstWhere('email', $email);

        if ($user === null) {
            $user = new User;
            $user->email = $email;
            $user->name = (string) ($this->option('name') ?: text(
                label: 'Display name',
                required: true,
            ));
            $plain = (string) ($this->option('password') ?: password(
                label: 'Password',
                required: true,
                validate: fn (string $value) => strlen($value) < 12
                    ? 'Use at least 12 characters.'
                    : null,
            ));

            // The prompt validates length; a --password flag bypasses the
            // prompt, so check it here too rather than trusting the caller.
            if (strlen($plain) < 12) {
                $this->error('The password must be at least 12 characters.');

                return self::FAILURE;
            }

            $user->password = Hash::make($plain);
        }

        // The panel requires a verified address; an account created here
        // is verified by the operator running the command.
        if ($user->email_verified_at === null) {
            $user->markEmailAsVerified();
        }
        $user->save();

        $user->assignRole($role);

        $this->info("[{$email}] can now sign in at /admin as {$role}.");

        return self::SUCCESS;
    }
}
