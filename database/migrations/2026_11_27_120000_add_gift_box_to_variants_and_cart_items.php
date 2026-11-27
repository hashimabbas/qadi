<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The gift box.
 *
 * A fragrance may be sold bare or inside the house's presentation box,
 * and the box costs more. The price with the box is stored per size, not
 * as one surcharge on the product: a 100 ml box is a different object
 * from a 30 ml box and the client prices them separately.
 *
 * `box_price` is the **whole** price with the box, not the extra. Staff
 * type the number the customer will see, and no later edit to `price`
 * can leave a stale surcharge behind.
 *
 * Null means this size has no box at all — some fragrances never get one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('box_price', 12, 2)
                ->nullable()
                ->after('compare_at_price');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->boolean('with_box')->default(false)->after('product_variant_id');
        });

        // The same size with and without its box are two different things
        // to buy at two different prices, so they are two lines. The old
        // one-line-per-size rule would have collapsed them into one.
        //
        // The new index is created BEFORE the old one is dropped: InnoDB
        // backs the `cart_id` foreign key with whatever index starts
        // with that column, and refuses to drop the last one standing
        // (errno 1553). SQLite rebuilds the whole table and so never
        // sees this — the test suite cannot catch it. See TRAPS.md.
        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_variant_id', 'with_box']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_cart_id_product_variant_id_unique');
        });
    }

    public function down(): void
    {
        // Same ordering rule in reverse, for the same foreign key.
        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_variant_id']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_cart_id_product_variant_id_with_box_unique');
            $table->dropColumn('with_box');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('box_price');
        });
    }
};
