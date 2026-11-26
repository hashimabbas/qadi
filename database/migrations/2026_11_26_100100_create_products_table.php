<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A product is one fragrance. It carries no price and no stock of its own —
 * those belong to its variants (the bottle sizes), so a single perfume can
 * be sold as 30ml, 50ml and 100ml without duplicating its story or images.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();

            // Translated copy (locale => text).
            $table->json('name');
            $table->json('tagline')->nullable();
            $table->json('description')->nullable();
            $table->json('story')->nullable();

            $table->foreignId('fragrance_family_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('gender')->default('unisex');

            $table->boolean('is_active')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('published_at')->nullable();

            // Search-engine overrides; falls back to name/description.
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // The storefront's hot path: active, published, newest first.
            $table->index(['is_active', 'published_at']);
            $table->index(['is_featured', 'sort_order']);
            $table->index('gender');
        });

        Schema::create('product_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fragrance_note_id')->constrained()->cascadeOnDelete();
            // top | heart | base
            $table->string('layer');
            $table->unsignedSmallInteger('sort_order')->default(0);

            // A note may appear in more than one layer of the same pyramid
            // (a rose that opens and lingers), but never twice in one layer.
            $table->unique(['product_id', 'fragrance_note_id', 'layer'], 'product_note_layer_unique');
            $table->index(['product_id', 'layer']);
        });

        Schema::create('occasion_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occasion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->unique(['occasion_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occasion_product');
        Schema::dropIfExists('product_notes');
        Schema::dropIfExists('products');
    }
};
