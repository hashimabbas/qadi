<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shopping bags.
 *
 * A bag belongs either to a signed-in customer or to an anonymous
 * visitor identified by a random token held in their session. When a
 * visitor signs in, the two are merged and the guest bag is discarded.
 *
 * Items store a quantity only, never a price: the cart always quotes
 * today's price from the variant. Prices are frozen at checkout, onto
 * the order, which is the record that must not change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();

            $table->string('token', 64)->nullable()->unique();

            $table->foreignId('governorate_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            // Touched on every change, so abandoned bags can be pruned.
            $table->timestamp('last_activity_at')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('last_activity_at');
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();

            $table->unsignedSmallInteger('quantity')->default(1);

            $table->timestamps();

            // One line per size; adding the same size again raises its
            // quantity rather than creating a second line.
            $table->unique(['cart_id', 'product_variant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
