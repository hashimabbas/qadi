<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The house's six accounts are on the page, in both languages.
 *
 * `ChromeLinksTest` drives the footer's internal paths over HTTP; these
 * are external and cannot be, so the contract here is narrower: every
 * account is rendered, spelled exactly as the client gave it, and
 * carries none of the share tokens the links arrived with. Nothing in
 * this test reaches the networks — a suite that called Instagram would
 * be slow, flaky, and would tell them whenever anyone ran it.
 *
 * Hand-written on purpose, like the paths in `ChromeLinksTest`: a test
 * that read `SOCIALS` out of the component would follow the component
 * into a typo.
 */
class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    /** Every account, as the client sent them on 2026-12-14. */
    private const ACCOUNTS = [
        'https://www.instagram.com/qadifragrance',
        'https://www.tiktok.com/@qadi.perfume.eg',
        'https://www.facebook.com/people/QADI-Perfume-EG/61593475266146/',
        'https://www.instagram.com/qadi.fragrance',
        'https://www.tiktok.com/@qadi.perfume.sd',
        'https://www.facebook.com/people/QADI-Perfume-SD/61593511444346/',
    ];

    /**
     * One-time parameters from whichever phone copied the link. They
     * expire, so a link carrying one rots quietly.
     */
    private const SHARE_TOKENS = ['igsi=', '_t=zs-', 'rdid=', 'share_url='];

    public function test_every_account_is_linked_from_the_footer(): void
    {
        foreach (['/', '/ar'] as $path) {
            $html = $this->get($path)->assertOk()->getContent() ?: '';

            foreach (self::ACCOUNTS as $account) {
                $this->assertStringContainsString(
                    'href="'.$account.'"',
                    $html,
                    "{$account} is not linked on {$path}.",
                );
            }
        }
    }

    public function test_the_two_countries_accounts_are_not_confused(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        // The Egyptian handle is a prefix of nothing, but the Sudanese
        // Instagram handle differs from the Egyptian one by a single
        // dot — `qadifragrance` against `qadi.fragrance`. A slip there
        // sends every Egyptian customer to the wrong house.
        $this->assertStringContainsString('instagram.com/qadifragrance"', $html);
        $this->assertStringContainsString('instagram.com/qadi.fragrance"', $html);
    }

    public function test_no_share_token_survived_into_a_link(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        foreach (self::SHARE_TOKENS as $token) {
            $this->assertStringNotContainsString($token, $html);
        }
    }

    public function test_the_placeholder_networks_are_gone(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        // These two pointed at Instagram and Facebook themselves for
        // weeks — a link that goes somewhere, just not to the house.
        $this->assertStringNotContainsString('href="https://instagram.com"', $html);
        $this->assertStringNotContainsString('href="https://facebook.com"', $html);
    }
}
