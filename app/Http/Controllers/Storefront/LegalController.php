<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Support\Facades\Lang;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The privacy policy and the terms of sale.
 *
 * Both are prose in `lang/{ar,en}/legal.php` rather than rows in the
 * database: they change once or twice a year, they must be reviewable
 * side by side in both languages, and a change to them is something a
 * repository should remember.
 *
 * The contact details and the two numbers the text quotes — how long a
 * transfer holds stock, how many days a return takes — are filled from
 * the shop settings, so the client changes one in the admin and both
 * pages follow rather than contradicting the checkout.
 */
class LegalController extends Controller
{
    public function privacy(): Response
    {
        return $this->page('privacy');
    }

    public function terms(): Response
    {
        return $this->page('terms');
    }

    private function page(string $document): Response
    {
        /** @var array{title: string, intro: string, sections: array<int, array{heading: string, body: string}>} $content */
        $content = Lang::get("legal.{$document}");

        $replacements = [
            'shop' => Settings::string('shop_name') ?: 'QADI',
            'email' => Settings::string('contact_email'),
            'phone' => Settings::string('contact_phone'),
            'hours' => (string) Settings::int('payment_hold_hours', 48),
            'days' => (string) Settings::int('returns_days', 14),
        ];

        return Inertia::render('legal/show', [
            'document' => $document,
            'title' => $this->fill($content['title'], $replacements),
            'intro' => $this->fill($content['intro'], $replacements),
            'sections' => array_map(
                fn (array $section): array => [
                    'heading' => $this->fill($section['heading'], $replacements),
                    'body' => $this->fill($section['body'], $replacements),
                ],
                $content['sections'],
            ),
            // The date the text last changed, not today's: a policy that
            // claims to have been updated this morning every morning
            // tells the reader nothing.
            'updated' => __('legal.updated', [
                'date' => Settings::string('legal_updated') ?: '2026-11-27',
            ]),
            'contact' => [
                'heading' => __('legal.contact_heading'),
                // Only when the client has given us something to quote.
                'body' => $replacements['email'] === '' && $replacements['phone'] === ''
                    ? null
                    : __('legal.contact_body', $replacements),
            ],
        ]);
    }

    /** @param  array<string, string>  $replacements */
    private function fill(string $line, array $replacements): string
    {
        foreach ($replacements as $key => $value) {
            $line = str_replace(':'.$key, $value, $line);
        }

        return $line;
    }
}
