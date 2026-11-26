<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The ways a fragrance is classified: its olfactory family, the individual
 * notes that build its pyramid, and the occasions it suits.
 *
 * Every customer-visible label is a JSON column holding one value per
 * locale (spatie/laravel-translatable), so Arabic and English live side by
 * side in one row instead of in parallel translation tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fragrance_families', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('sort_order');
        });

        Schema::create('fragrance_notes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->timestamps();
        });

        Schema::create('occasions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occasions');
        Schema::dropIfExists('fragrance_notes');
        Schema::dropIfExists('fragrance_families');
    }
};
