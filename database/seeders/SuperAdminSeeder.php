<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The first account that can open the back office.
 *
 * Somebody has to be let in before anybody can be let in through the
 * panel, and on a shared host there is often no interactive terminal to
 * run `qadi:admin` in — the client uploads files and runs a seeder from
 * a one-line form. This is that account.
 *
 * **Nothing here is a password in the repository.** The address and the
 * password come from the environment; with no password set it generates
 * one, prints it once, and says so. A default like `password` would be
 * the shop's front door, written down in a public git history.
 *
 * Idempotent: run twice and the second run grants the role and leaves
 * the existing password alone. Promoting an account you already use is
 * the normal case, and resetting its password would be a surprise.
 *
 *     QADI_SUPER_ADMIN_EMAIL=owner@example.com php artisan db:seed --class=SuperAdminSeeder
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // The roles and their permissions have to be there first: a role
        // assigned before it exists throws, and an account with no
        // permission is turned away at the panel's door.
        $this->call(RoleSeeder::class);

        // Through config, not env(): a seeder runs from artisan, and
        // `config:cache` on the live host makes every env() call null.
        $email = (string) config('qadi.super_admin.email');
        $name = (string) config('qadi.super_admin.name');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Rather than create an account with a blank address that the
            // login screen can never match.
            $this->command?->error("[{$email}] is not an email address. Set QADI_SUPER_ADMIN_EMAIL.");

            return;
        }

        $user = User::firstWhere('email', $email);
        $generated = null;

        if ($user === null) {
            $password = (string) config('qadi.super_admin.password', '');

            if ($password === '') {
                // 32 characters, letters and numbers only. The entropy is
                // the length, not the punctuation, and this one is read
                // off a terminal and typed into a login form by hand —
                // symbols there are a transcription error waiting, and a
                // quoting error if it is pasted into a command.
                $generated = $password = Str::password(32, symbols: false);
            }

            $user = new User;
            $user->email = $email;
            $user->name = $name;
            // Hashed by User's `password` cast.
            $user->password = $password;
        }

        // The panel refuses an unverified address, and there is no inbox
        // on a fresh install to click a link in.
        if ($user->email_verified_at === null) {
            $user->markEmailAsVerified();
        }

        $user->save();
        $user->assignRole(User::SUPER_ADMIN_ROLE);

        $this->command?->info("[{$email}] is a super-admin and can sign in at /admin.");

        if ($generated !== null) {
            $this->command?->warn('Generated password (shown once, change it after signing in):');
            $this->command?->line("  {$generated}");
        }
    }
}
