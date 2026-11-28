<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages sent from the contact page.
 *
 * The shop has no help desk and no inbox the developer controls, so the
 * message is stored here and worked from the admin panel. A row is a
 * record of someone asking for something: it is never edited, only
 * answered and marked as dealt with, by a named person.
 *
 * What is deliberately *not* stored: the sender's IP address. The
 * published privacy policy lists what the shop keeps, and adding a
 * category of personal data the policy does not mention would make that
 * page a lie — see `DECISIONS.md` 18 for why those pages quote the
 * database rather than drift from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();

            // Set when a signed-in customer writes, null for a guest —
            // the contact page never asks anyone to make an account.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');

            // Phone is the channel the shop actually answers on, so it is
            // required and stored in one shape; email is optional, as it
            // is at checkout.
            $table->string('phone', 20);
            $table->string('email')->nullable();

            $table->string('topic', 32);
            $table->text('message');

            // The language it was written in, so staff reply in it rather
            // than guessing from the name — the same reason orders carry it.
            $table->string('locale', 5);

            // Null means nobody has dealt with it yet. That is the queue
            // the admin's navigation badge counts.
            $table->timestamp('handled_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('staff_note')->nullable();

            $table->timestamps();

            // The list the manager lives in: unanswered first, oldest first.
            $table->index(['handled_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
