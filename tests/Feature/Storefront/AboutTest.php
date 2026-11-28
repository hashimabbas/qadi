<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * The house page, built from the client's brand book.
 *
 * The header and the footer have both linked `/about` since the
 * storefront was built, and the footer links `/about#mission` as well.
 */
class AboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_answers_in_both_languages(): void
    {
        $this->get('/about')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('about/index')
                ->where('translations.about.heading', 'The Art of Fragrance')
                ->where('translations.about.motto_other', 'فن العطور'),
        );

        $this->get('/ar/about')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('about/index')
                ->where('translations.about.heading', 'فن العطور')
                ->where('translations.about.motto_other', 'The Art of Fragrance'),
        );
    }

    /**
     * The mission, the vision and the mark are the brand book's, and every
     * line of all three has to exist in both languages — a half-translated
     * page is the failure this project keeps finding late.
     */
    public function test_every_line_exists_in_both_languages(): void
    {
        $en = __('storefront.about', locale: 'en');
        $ar = __('storefront.about', locale: 'ar');

        $this->assertIsArray($en);
        $this->assertIsArray($ar);

        $flatten = function (array $lines, string $prefix = '') use (&$flatten): array {
            $flat = [];

            foreach ($lines as $key => $value) {
                $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
                $flat = [...$flat, ...(is_array($value) ? $flatten($value, $path) : [$path => $value])];
            }

            return $flat;
        };

        $english = $flatten($en);
        $arabic = $flatten($ar);

        $this->assertSame(array_keys($english), array_keys($arabic));

        foreach ($arabic as $key => $line) {
            $this->assertNotSame(
                $english[$key],
                $line,
                "about.{$key} is the same string in both languages — untranslated?",
            );
        }
    }

    /**
     * The story is told once, by the home page's own strings, so the two
     * pages cannot drift into two accounts of the same business.
     */
    public function test_the_story_is_not_a_second_copy(): void
    {
        $about = __('storefront.about', locale: 'en');

        $this->assertIsArray($about);
        $this->assertArrayNotHasKey('story', $about);

        // And the page can still reach the one copy there is.
        $this->get('/about')->assertInertia(
            fn (AssertableInertia $page) => $page->where(
                'translations.home.story.pull',
                'Starting over never stopped us — it inspired us to grow stronger.',
            ),
        );
    }

    /** `/about#mission` is in the footer, and the anchor has to exist. */
    public function test_the_mission_anchor_is_rendered(): void
    {
        $this->get('/about')->assertSee('id="mission"', false);
    }

    /**
     * The storefront's pages take no layout from `app.tsx`; one left off
     * that list ships wearing the starter kit's sidebar. See TRAPS.
     */
    public function test_the_page_does_not_wear_the_account_shell(): void
    {
        foreach (['/about', '/ar/about'] as $path) {
            $this->get($path)
                ->assertDontSee('Documentation')
                ->assertDontSee('Repository');
        }
    }
}
