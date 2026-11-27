<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The privacy policy and the terms of sale.
 *
 * The checkout makes every customer agree to these before an order
 * exists, so the two pages must be there, in both languages, and must
 * quote the same numbers the checkout does.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_pages_answer_in_both_languages(): void
    {
        foreach (['/privacy', '/terms'] as $path) {
            $this->get($path)->assertOk();
            $this->get('/en'.$path)->assertOk();
        }
    }

    public function test_the_privacy_page_is_prose_in_the_language_being_read(): void
    {
        $this->get('/privacy')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('legal/show')
                ->where('document', 'privacy')
                ->where('title', 'سياسة الخصوصية')
                ->has('sections', 6),
        );

        $this->get('/en/privacy')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('title', 'Privacy Policy')
                ->has('sections', 6),
        );
    }

    /**
     * The terms quote how long a transfer holds stock and how long a
     * return takes. Both are settings, and a policy that contradicts the
     * checkout is worse than no policy.
     */
    public function test_the_terms_quote_the_shop_s_own_numbers(): void
    {
        Settings::put(['payment_hold_hours' => 72, 'returns_days' => 7]);

        $this->get('/en/terms')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('title', 'Terms of Sale')
                // `where` hands a closure a Collection, not an array.
                ->where('sections', function (Collection $sections): bool {
                    $prose = $sections->pluck('body')->implode(' ');

                    return str_contains($prose, 'for 72 hours')
                        && str_contains($prose, 'you have 7 days');
                }),
        );
    }

    /** Nothing is left reading ":email" when the client has given none. */
    public function test_the_contact_block_is_absent_until_there_is_something_to_quote(): void
    {
        $this->get('/en/privacy')->assertInertia(
            fn (AssertableInertia $page) => $page->where('contact.body', null),
        );

        Settings::put(['contact_email' => 'hello@qadi.test']);

        $this->get('/en/privacy')->assertInertia(
            fn (AssertableInertia $page) => $page->where(
                'contact.body',
                fn (string $body): bool => str_contains($body, 'hello@qadi.test')
                    && ! str_contains($body, ':'),
            ),
        );
    }
}
