<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | The first back-office account
    |--------------------------------------------------------------------------
    |
    | Read by SuperAdminSeeder, which is how somebody gets into the panel on
    | a host with no terminal. The password is deliberately empty here: with
    | nothing set, the seeder generates one and prints it once. A default
    | written into this file would be the shop's front door, in a git history.
    |
    | These are config and not settings rows because they are read before
    | there is anybody who could edit a settings row.
    |
    */

    // `?:` and not a second argument to env(): a key written in `.env`
    // with nothing after the `=` is an empty string, not an absent value,
    // and the default would never be reached — the seeder would be handed
    // a blank email and create an account nobody can sign in to.
    'super_admin' => [
        'name' => env('QADI_SUPER_ADMIN_NAME') ?: 'QADI',
        'email' => env('QADI_SUPER_ADMIN_EMAIL') ?: 'owner@qadi-perfumes.com',
        'password' => env('QADI_SUPER_ADMIN_PASSWORD') ?: null,
    ],

];
