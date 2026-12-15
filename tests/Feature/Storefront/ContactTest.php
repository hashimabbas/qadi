<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The contact page, and the message it stores.
 *
 * The page is the shop's inbox: nothing is emailed anywhere, so if a row
 * is not written the enquiry is simply lost. That is what most of these
 * tests are about.
 */
class ContactTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> */
    private array $valid = [
        'name' => 'Hashim Abbas',
        'phone' => '01012345678',
        'email' => 'hashim@example.test',
        'topic' => 'fragrance',
        'message' => 'Do you ship the 100ml size to Aswan?',
        'accept_terms' => true,
    ];

    public function test_the_page_answers_in_both_languages(): void
    {
        $this->get('/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('contact/index')
                ->has('topics', 4)
                ->where('topics.0.label', 'An order I have placed')
                ->where('consent', fn (string $line): bool => str_contains($line, 'Privacy Policy')),
        );

        $this->get('/ar/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('topics.0.label', 'طلب اشتريته')
                ->where('consent', fn (string $line): bool => str_contains($line, 'سياسة الخصوصية')),
        );
    }

    public function test_a_message_is_stored(): void
    {
        $response = $this->post('/contact', $this->valid);

        $response->assertRedirect('/contact');

        $message = ContactMessage::query()->sole();

        $this->assertSame('Hashim Abbas', $message->name);
        $this->assertSame('hashim@example.test', $message->email);
        $this->assertSame(ContactTopic::Fragrance, $message->topic);
        $this->assertSame('Do you ship the 100ml size to Aswan?', $message->message);

        // Nobody has dealt with it: this is what the admin badge counts.
        $this->assertNull($message->handled_at);
        $this->assertNull($message->handled_by);
        $this->assertSame(1, ContactMessage::query()->unhandled()->count());
    }

    /**
     * The language it was written in, so staff reply in it rather than
     * guessing from the name — the same reason an order carries it.
     */
    public function test_a_message_records_the_language_it_was_written_in(): void
    {
        $this->post('/ar/contact', $this->valid)->assertRedirect('/ar/contact');

        $this->assertSame('ar', ContactMessage::query()->sole()->locale);

        ContactMessage::query()->delete();

        $this->post('/contact', $this->valid);

        $this->assertSame('en', ContactMessage::query()->sole()->locale);
    }

    /**
     * One shape in the database, whatever shape was typed — otherwise the
     * same person is three people to the admin's search box.
     */
    public function test_the_phone_is_normalised(): void
    {
        $this->post('/contact', [...$this->valid, 'phone' => '+20 101 234 5678']);

        $message = ContactMessage::query()->sole();

        $this->assertSame('01012345678', $message->phone);
        // And the WhatsApp link the admin opens is built from it.
        $this->assertSame(
            'https://api.whatsapp.com/send?phone=201012345678',
            $message->whatsappUrl(),
        );
    }

    /**
     * A foreign number keeps its country code, and the WhatsApp link the
     * manager clicks is built from that and not from a guessed `20`.
     */
    public function test_a_foreign_number_keeps_its_country_code(): void
    {
        $this->post('/contact', [...$this->valid, 'phone' => '00249 91 234 5678']);

        $message = ContactMessage::query()->sole();

        $this->assertSame('+249912345678', $message->phone);
        $this->assertSame(
            'https://api.whatsapp.com/send?phone=249912345678',
            $message->whatsappUrl(),
        );
    }

    public function test_an_email_is_optional_but_a_phone_is_not(): void
    {
        $this->post('/contact', [...$this->valid, 'email' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull(ContactMessage::query()->sole()->email);

        $this->post('/contact', [...$this->valid, 'phone' => ''])
            ->assertSessionHasErrors('phone');

        // A landline cannot be messaged back, so it is not a contact.
        $this->post('/contact', [...$this->valid, 'phone' => '0221234567'])
            ->assertSessionHasErrors('phone');

        $this->assertSame(1, ContactMessage::query()->count());
    }

    /** Consent is the reason the shop may keep any of this. */
    public function test_nothing_is_stored_without_consent(): void
    {
        $this->post('/contact', [...$this->valid, 'accept_terms' => false])
            ->assertSessionHasErrors('accept_terms');

        $this->assertSame(0, ContactMessage::query()->count());
    }

    /** "Call me" with nothing else is a message nobody can act on. */
    public function test_a_message_too_short_to_act_on_is_rejected(): void
    {
        $this->post('/contact', [...$this->valid, 'message' => 'hi'])
            ->assertSessionHasErrors('message');

        $this->post('/contact', [...$this->valid, 'topic' => 'complaint'])
            ->assertSessionHasErrors('topic');

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_a_signed_in_customer_is_recorded_and_their_details_prefilled(): void
    {
        $user = User::factory()->create(['name' => 'Laila Saeed', 'email' => 'laila@example.test']);

        $this->actingAs($user)->get('/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('prefill.name', 'Laila Saeed')
                ->where('prefill.email', 'laila@example.test'),
        );

        $this->actingAs($user)->post('/contact', $this->valid);

        $this->assertSame($user->id, ContactMessage::query()->sole()->user_id);
    }

    /** A guest gets no prefill and no error about one. */
    public function test_a_guest_sees_an_empty_form(): void
    {
        $this->get('/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('prefill.name', '')
                ->where('prefill.email', ''),
        );
    }

    /**
     * The page prints only the lines the client has actually filled in.
     * An empty block beats inviting a call to nowhere.
     */
    public function test_the_direct_lines_appear_only_once_the_client_has_given_them(): void
    {
        $this->get('/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('reach.email', null)
                ->where('reach.phone', null)
                ->where('reach.whatsapp', null),
        );

        Settings::put([
            'contact_email' => 'hello@qadi.test',
            'contact_phone' => '0223456789',
            'whatsapp_number' => '+20 100 000 0000',
        ]);

        $this->get('/contact')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('reach.email', 'hello@qadi.test')
                ->where('reach.phone', '0223456789')
                // Digits only, no plus and no spaces, and no `text=`:
                // an empty draft is worse than none.
                ->where('reach.whatsapp', 'https://api.whatsapp.com/send?phone=201000000000'),
        );
    }

    /**
     * Found live, not by a test: the custom messages came back in Arabic
     * while Laravel's own came back in English on the same page, because
     * the project had no `lang/ar/validation.php`. The fix covers the
     * checkout's fields too.
     */
    public function test_the_arabic_form_answers_entirely_in_arabic(): void
    {
        $response = $this->post('/ar/contact', [
            'name' => 'X',
            'phone' => '0221234567',
            'topic' => 'other',
            'message' => 'hi',
            'accept_terms' => false,
        ]);

        $response->assertSessionHasErrors(['name', 'phone', 'message', 'accept_terms']);

        /** @var ViewErrorBag $bag */
        $bag = $response->getSession()->get('errors');
        $errors = $bag->getBag('default')->all();

        $this->assertCount(4, $errors);

        foreach ($errors as $error) {
            // Latin digits are deliberate in Arabic here (`Money` does the
            // same), so only runs of Latin letters give an English sentence
            // away.
            $this->assertDoesNotMatchRegularExpression(
                '/[A-Za-z]{3,}/',
                $error,
                "An English sentence reached an Arabic page: {$error}",
            );
        }

        // And the field is named as the customer sees it, not as the
        // database spells it.
        $this->assertStringContainsString('الاسم', $errors[0]);
    }

    /**
     * The only public endpoint that writes a row with no purchase behind
     * it, so it is the one a script would hammer.
     */
    public function test_the_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', [...$this->valid, 'message' => "Message number {$i} please."])
                ->assertRedirect('/contact');
        }

        $this->post('/contact', $this->valid)->assertStatus(429);

        $this->assertSame(5, ContactMessage::query()->count());
    }
}
