<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every destination the header and the footer offer answers.
 *
 * This is the guard for a bug the suite shipped for weeks. The header's
 * navigation, the footer's three columns and the home page's primary
 * gold button all carried hrefs that had never had a route behind them:
 * `/collection` — the loudest button in the shop — plus `/shipping`,
 * `/returns` and `/orders/track`, each 404 in both languages, on every
 * page. `/orders/track` is the one of the four that has since been
 * built, and its row moved up into the list below rather than out. Two more, `?type=discovery` and `?type=gift`, resolved but did
 * nothing: `type` is not one of `ShopController`'s filters, so a "Gift
 * Guide" link showed the entire catalogue.
 *
 * Nothing failed, because every existing test renders a page and then
 * reads its props. None of them followed a link. The storefront's
 * furniture is the one thing on all of it, which made these the most
 * frequently shipped broken links in the project.
 *
 * The list below is the contract: a path added to `site-header.tsx` or
 * `site-footer.tsx` belongs here too. It is deliberately hand-written
 * rather than parsed out of the TSX — a test that reads the component it
 * is testing would follow the component into being wrong.
 */
class ChromeLinksTest extends TestCase
{
    use RefreshDatabase;

    /** Paths as the components hold them, before the locale prefix. */
    private const CHROME_PATHS = [
        // The header's navigation, in its order.
        '/',
        '/shop',
        '/about',
        '/contact',
        // The footer, column by column.
        '/about#mission',
        '/privacy',
        '/terms',
        // The bag, which the header's icon points at.
        '/cart',
        // Built on 2026-12-01, so the footer promises it again.
        '/orders/track',
    ];

    public function test_every_chrome_destination_answers_in_both_languages(): void
    {
        foreach (self::CHROME_PATHS as $path) {
            foreach (['', '/ar'] as $prefix) {
                // A fragment is the browser's business and never reaches
                // Laravel, so it is stripped before the request — the
                // anchor itself is asserted by `AboutTest`.
                $target = $prefix.strtok($path, '#');

                $this->get($target === '' ? '/' : $target)
                    ->assertSuccessful();
            }
        }
    }

    /**
     * The paths that used to be linked are still gone.
     *
     * Not a formality: the point of the list above is that it matches
     * what exists, and a session that builds `/returns` must move its
     * row back into the footer rather than leave the link pointing at
     * the terms of sale. This fails when that day comes, which is the
     * only reminder there is.
     */
    public function test_the_pages_the_footer_no_longer_promises_are_still_unbuilt(): void
    {
        foreach (['/collection', '/shipping', '/returns'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    /**
     * An unknown query parameter must not look like a filter.
     *
     * `?type=gift` sat in the footer and resolved with a 200 while being
     * ignored outright — `type` is not one of `ShopController`'s
     * filters, so the "Gift Guide" was the whole catalogue. The shop
     * answering rather than failing is correct; a link relying on it is
     * not, and this records which parameters actually do something.
     */
    public function test_an_unknown_filter_is_ignored_rather_than_honoured(): void
    {
        $response = $this->get('/shop?type=gift');

        $response->assertSuccessful();

        $filters = $response->getOriginalContent()
            ->getData()['page']['props']['filters'];

        $this->assertArrayNotHasKey('type', $filters);
    }
}
