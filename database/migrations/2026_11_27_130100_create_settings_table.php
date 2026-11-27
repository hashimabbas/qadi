<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shop settings that staff change without a deploy.
 *
 * The bank account shown at checkout and the WhatsApp number that receives
 * payment notices belong here and not in `config/`: they are the client's
 * details, they will change, and changing them must not need a developer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            // JSON, so a setting can hold a bilingual pair without a
            // second table and without guessing at a separator.
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
