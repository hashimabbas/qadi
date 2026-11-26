<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Egypt's governorates, each with its own delivery charge and window.
 *
 * Rates live in the database rather than in a config file because the
 * shop changes them with the courier's tariff, without a deployment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('governorates', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->json('name');

            $table->decimal('shipping_fee', 10, 2)->default(0);

            // The quoted delivery window, in days.
            $table->unsignedTinyInteger('delivery_days_min')->default(2);
            $table->unsignedTinyInteger('delivery_days_max')->default(5);

            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('governorates');
    }
};
