<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The language the order was placed in.
 *
 * A queued email renders long after the request is gone, and a staff
 * member picking up the phone needs to know which language to open with.
 * Neither can be derived from the order's other columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('locale', 5)->default(SetLocale::DEFAULT)->after('customer_email');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
