<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A variant is one purchasable bottle: a size, its own SKU, its own price
 * and its own stock. Orders reference variants, never products.
 *
 * Money is DECIMAL, not FLOAT: MySQL evaluates DECIMAL arithmetic exactly,
 * so totals and discounts never drift by a piastre.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->string('sku')->unique();
            $table->string('barcode')->nullable();

            $table->unsignedSmallInteger('size_ml');

            $table->decimal('price', 12, 2);
            // The struck-through "was" price; null when not on offer.
            $table->decimal('compare_at_price', 12, 2)->nullable();
            // Internal only — never exposed to the storefront.
            $table->decimal('cost', 12, 2)->nullable();

            $table->integer('stock_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->boolean('allow_backorder')->default(false);

            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // One size per fragrance.
            $table->unique(['product_id', 'size_ml']);
            $table->index(['product_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
