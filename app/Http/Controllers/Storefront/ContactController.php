<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\ContactTopic;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Support\Locale;
use App\Support\Settings;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The contact page.
 *
 * Both the header and the footer have linked `/contact` since the
 * storefront was built; until now it was a dead link. The page does two
 * things: it prints the ways to reach the shop that the client has
 * actually filled in, and it stores a message for the manager to work
 * from in the admin panel.
 *
 * Nothing is emailed anywhere. The shop has no inbox this code controls,
 * and a message silently lost in a mail queue is worse than one sitting
 * in a list with a badge on it — the admin is the inbox.
 */
class ContactController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('contact/index', [
            'topics' => $this->topicOptions(),
            'consent' => __('contact.consent'),

            // Only what the client has filled in. An empty block beats a
            // page that invites a phone call to nowhere.
            'reach' => [
                'email' => Settings::string('contact_email') ?: null,
                'phone' => Settings::string('contact_phone') ?: null,
                'whatsapp' => Settings::whatsappNumber() === ''
                    ? null
                    : WhatsApp::link(Settings::whatsappNumber()),
            ],

            // A signed-in customer should not have to type what the shop
            // already knows.
            // `!== null` rather than `?->`: a guest is the normal case
            // here, and this is the shape the rest of the storefront uses.
            'prefill' => [
                'name' => $user !== null ? $user->name : '',
                'email' => $user !== null ? $user->email : '',
            ],
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        ContactMessage::query()->create([
            'user_id' => $request->user()?->id,
            'name' => $request->validated('name'),
            // Off the request, not the validated set: `passedValidation()`
            // normalised the phone after validation ran, so the validated
            // array still holds whatever shape was typed.
            'phone' => $request->input('phone'),
            'email' => $request->validated('email'),
            'topic' => $request->validated('topic'),
            'message' => $request->validated('message'),
            // What they wrote in, so staff answer in it.
            'locale' => Locale::current(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('contact.sent'),
        ]);

        // Back to the page, not onward: there is nothing to go on to, and
        // a redirect clears the form so a double submit cannot repeat it.
        return redirect()->to(Locale::route('contact'));
    }

    /** @return array<int, array{value: string, label: string}> */
    private function topicOptions(): array
    {
        return array_map(
            fn (ContactTopic $topic): array => [
                'value' => $topic->value,
                'label' => $topic->label(),
            ],
            ContactTopic::cases(),
        );
    }
}
