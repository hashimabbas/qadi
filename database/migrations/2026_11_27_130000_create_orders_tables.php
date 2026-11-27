<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders.
 *
 * A cart is a wish and quotes today's prices; an order is a **record** and
 * freezes them. Every number and every name a customer agreed to is copied
 * onto the order at the moment of purchase, so a later price edit, a
 * renamed fragrance or a withdrawn size cannot rewrite history.
 *
 * The buyer need not have an account, so the order carries its own copy of
 * who to deliver to. Phone is required, email is not: an Egyptian order is
 * identified by its phone number.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Human-facing and stable: it is read out on the phone and
            // typed into a WhatsApp message to match a payment to a row.
            $table->string('number', 20)->unique();

            // A signed-out buyer owns the order through an unguessable
            // token, since there is no account to check them against.
            $table->uuid('token')->unique();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('customer_name');
            $table->string('customer_phone', 20);
            $table->string('customer_email')->nullable();

            $table->foreignId('governorate_id')->constrained();
            $table->string('city');
            $table->string('street');
            $table->text('notes')->nullable();

            $table->string('status', 32);
            $table->string('payment_method', 32);
            $table->string('payment_status', 32);

            // Frozen at purchase. `shipping_fee` is the governorate's fee
            // on the day, not a live lookup.
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_fee', 12, 2);
            $table->decimal('total', 12, 2);

            // What the buyer typed off their transfer, and what the staff
            // member decided about it. The receipt itself lives in the
            // shop's WhatsApp — see DECISIONS.md 15.
            $table->string('payment_reference')->nullable();
            $table->timestamp('payment_reviewed_at')->nullable();
            $table->foreignId('payment_reviewed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->text('payment_note')->nullable();

            // Stock is held while a transfer is awaited, so the wait has
            // an end. Null for cash on delivery, which holds nothing open.
            $table->timestamp('payment_due_at')->nullable();

            $table->timestamp('placed_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'placed_at']);
            $table->index(['payment_status', 'payment_due_at']);
            $table->index('customer_phone');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // Kept for stock and for "order it again", but nothing is read
            // through it at display time: a deleted variant must not blank
            // out a line on a year-old order.
            $table->foreignId('product_variant_id')->nullable()
                ->constrained()->nullOnDelete();

            // The frozen copy. Product name is bilingual JSON, exactly as
            // it read on the day.
            $table->json('product_name');
            $table->string('sku')->nullable();
            $table->unsignedSmallInteger('size_ml');
            $table->boolean('with_box');

            $table->unsignedSmallInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('line_total', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
