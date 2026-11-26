<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Reference data only — the rows the application cannot run without.
     *
     * Roles are required before any admin account can reach the panel, and
     * the governorates are the shipping table itself. DemoCatalogSeeder is
     * deliberately left out: a fresh install should not invent products.
     * Run it explicitly with `--class=DemoCatalogSeeder` when you want
     * something to look at.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            GovernorateSeeder::class,
        ]);
    }
}
