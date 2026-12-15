<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which country a delivery destination is in.
 *
 * The table was Egypt's governorates and nothing else, so the country was
 * implied by the table's own name. The client sells to Sudan too, at one
 * flat rate for the whole country rather than a row per state — so the
 * list now holds destinations of two kinds, and a row has to say which.
 *
 * The table keeps its name. Renaming it would move the `governorate_id`
 * on every order ever placed, and rewrite nine files, to buy nothing a
 * column does not already buy. `DECISIONS.md` 31.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('governorates', function (Blueprint $table) {
            // Every row that exists is Egyptian, which is why the default
            // is not merely a convenience: it backfills them correctly.
            $table->char('country', 2)->default('EG')->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('governorates', function (Blueprint $table) {
            $table->dropColumn('country');
        });
    }
};
