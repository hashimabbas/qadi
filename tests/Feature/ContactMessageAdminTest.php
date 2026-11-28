<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ContactTopic;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Models\ContactMessage;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The back office side of a contact message: the queue of people waiting,
 * and marking one as dealt with.
 *
 * The admin is the shop's inbox — nothing is emailed anywhere — so a
 * message that does not appear in this list is an enquiry nobody will
 * ever answer.
 */
class ContactMessageAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->staff = User::factory()->create(['email_verified_at' => now()]);
        $this->staff->assignRole('admin');

        $this->actingAs($this->staff);
    }

    public function test_the_waiting_queue_holds_only_unanswered_messages(): void
    {
        $waiting = ContactMessage::factory()->create();
        $done = ContactMessage::factory()->handled()->create();

        Livewire::test(ListContactMessages::class)
            ->set('activeTab', 'waiting')
            ->assertCanSeeTableRecords([$waiting])
            ->assertCanNotSeeTableRecords([$done]);

        Livewire::test(ListContactMessages::class)
            ->set('activeTab', 'all')
            ->assertCanSeeTableRecords([$waiting, $done]);
    }

    /**
     * Phone first in the search, because somebody ringing back reads out
     * their number long before they spell their name.
     */
    public function test_a_message_is_found_by_phone_name_or_email(): void
    {
        $laila = ContactMessage::factory()->create([
            'name' => 'Laila Saeed',
            'phone' => '01122334455',
            'email' => 'laila@example.test',
        ]);
        $other = ContactMessage::factory()->create(['phone' => '01099887766']);

        foreach (['01122334455', 'Laila', 'laila@example.test'] as $term) {
            Livewire::test(ListContactMessages::class)
                ->set('activeTab', 'all')
                ->searchTable($term)
                ->assertCanSeeTableRecords([$laila])
                ->assertCanNotSeeTableRecords([$other]);
        }
    }

    /** Triage: the stockist enquiries without reading the rest. */
    public function test_messages_can_be_filtered_by_topic_and_language(): void
    {
        $wholesale = ContactMessage::factory()
            ->topic(ContactTopic::Wholesale)
            ->create(['locale' => 'ar']);

        $fragrance = ContactMessage::factory()
            ->topic(ContactTopic::Fragrance)
            ->create(['locale' => 'en']);

        Livewire::test(ListContactMessages::class)
            ->set('activeTab', 'all')
            ->filterTable('topic', ContactTopic::Wholesale->value)
            ->assertCanSeeTableRecords([$wholesale])
            ->assertCanNotSeeTableRecords([$fragrance]);

        Livewire::test(ListContactMessages::class)
            ->set('activeTab', 'all')
            ->filterTable('locale', 'en')
            ->assertCanSeeTableRecords([$fragrance])
            ->assertCanNotSeeTableRecords([$wholesale]);
    }

    /** The badge is the only thing that tells the manager somebody is waiting. */
    public function test_the_navigation_badge_counts_the_people_waiting(): void
    {
        $this->assertNull(ContactMessageResource::getNavigationBadge());

        ContactMessage::factory()->count(3)->create();
        ContactMessage::factory()->handled()->create();

        $this->assertSame('3', ContactMessageResource::getNavigationBadge());
    }

    /**
     * A person says it is dealt with, and the record keeps which person —
     * the same rule the order queue follows.
     */
    public function test_marking_a_message_handled_records_who_did_it(): void
    {
        $message = ContactMessage::factory()->create();

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('markHandled', ['staff_note' => 'Rang her back, 100ml is in stock.']);

        $message->refresh();

        $this->assertTrue($message->isHandled());
        $this->assertSame($this->staff->id, $message->handled_by);
        $this->assertSame('Rang her back, 100ml is in stock.', $message->staff_note);
        $this->assertSame(0, ContactMessage::query()->unhandled()->count());
    }

    /** Reopening puts it back in the queue and keeps what was written. */
    public function test_reopening_returns_a_message_to_the_queue_without_losing_the_note(): void
    {
        $message = ContactMessage::factory()->handled()->create([
            'handled_by' => $this->staff->id,
            'staff_note' => 'Said we would call Sunday.',
        ]);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('reopen');

        $message->refresh();

        $this->assertFalse($message->isHandled());
        $this->assertNull($message->handled_by);
        $this->assertSame('Said we would call Sunday.', $message->staff_note);
    }

    /**
     * Handling a reopened message with an empty note must not wipe what
     * the first person wrote.
     */
    public function test_handling_again_with_no_note_keeps_the_earlier_one(): void
    {
        $message = ContactMessage::factory()->create([
            'staff_note' => 'Left a voicemail.',
        ]);

        Livewire::test(ViewContactMessage::class, ['record' => $message->getKey()])
            ->callAction('markHandled', ['staff_note' => '']);

        $this->assertSame('Left a voicemail.', $message->refresh()->staff_note);
    }

    /** Staff do not write messages to themselves. */
    public function test_a_message_cannot_be_created_from_the_admin(): void
    {
        $this->assertFalse(ContactMessageResource::canCreate());
    }

    /** The two the manager is expected to answer the same day. */
    public function test_the_urgent_topics_are_orders_and_wholesale(): void
    {
        $this->assertTrue(ContactTopic::Order->isUrgent());
        $this->assertTrue(ContactTopic::Wholesale->isUrgent());
        $this->assertFalse(ContactTopic::Fragrance->isUrgent());
        $this->assertFalse(ContactTopic::Other->isUrgent());
    }

    /**
     * The admin reads English whatever the customer wrote in, so a topic
     * badge does not change language with the staff member's own locale.
     */
    public function test_topic_labels_are_english_in_the_admin(): void
    {
        app()->setLocale('ar');

        $this->assertSame('طلب اشتريته', ContactTopic::Order->label());
        $this->assertSame('An order I have placed', ContactTopic::Order->adminLabel());
    }
}
