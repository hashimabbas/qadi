<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The tab, and what a shared link looks like.
 *
 * The shop shipped for three weeks with Laravel's logo in the tab and the
 * word "Laravel" in the title, because `APP_NAME` was never changed and
 * the starter kit's favicon was never replaced. Both are the first thing
 * a customer sees of the house and neither is visible from inside a page,
 * which is why nothing caught it.
 */
class BrandMetaTest extends TestCase
{
    use RefreshDatabase;

    /** The files the head points at have to exist, or the tab falls back to nothing. */
    public function test_every_icon_the_page_asks_for_is_on_disk(): void
    {
        foreach ([
            'favicon.svg',
            'favicon.ico',
            'apple-touch-icon.png',
            'icon-192.png',
            'icon-512.png',
            'site.webmanifest',
            'brand-wordmark.svg',
            'images/og-card.png',
        ] as $asset) {
            $this->assertTrue(
                File::exists(public_path($asset)),
                "The page asks for /{$asset} and it is not there.",
            );
        }
    }

    /** Laravel's own mark shipped in these three files. It must not come back. */
    public function test_the_icons_are_the_house_s_own_artwork(): void
    {
        $svg = File::get(public_path('favicon.svg'));

        $this->assertStringContainsString('QADI', $svg);
        // The mark's viewBox, taken from `components/brand/qadi-mark.tsx`.
        // Laravel's starter favicon is 166x166 and has no title.
        $this->assertStringNotContainsString('viewBox="0 0 166 166"', $svg);
        $this->assertStringContainsString('#050d34', $svg);
    }

    public function test_the_head_names_the_house_and_not_the_framework(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        $this->assertStringNotContainsString('Laravel', $html);
        $this->assertStringContainsString('<link rel="icon" href="'.Brand::icon().'"', $html);
        $this->assertStringContainsString('name="theme-color" content="#050d34"', $html);
    }

    /**
     * The back office is a second site in the same window.
     *
     * Filament renders its own layout and emits **no** icon link unless
     * one is named, so the admin tab fell back to whatever `/favicon.ico`
     * the browser had cached — Laravel's, on any machine that had seen the
     * starter kit. The client's screenshot was of that tab.
     */
    public function test_the_admin_panel_carries_the_house_s_icon_too(): void
    {
        $html = $this->get('/admin/login')->assertOk()->getContent() ?: '';

        $this->assertStringContainsString(Brand::icon(), $html);
        $this->assertStringContainsString('brand-wordmark.svg', $html);
        $this->assertStringNotContainsString('Laravel', $html);
    }

    /**
     * Every icon URL carries the version, and that is the only reason a
     * browser ever fetches a new one: the files were replaced once
     * already and the tab kept drawing the old mark.
     */
    public function test_the_icon_urls_are_versioned(): void
    {
        $html = $this->get('/')->assertOk()->getContent() ?: '';

        foreach ([Brand::icon(), Brand::legacyIcon(), Brand::appleTouchIcon(), Brand::manifest()] as $url) {
            $this->assertStringContainsString('?v='.Brand::VERSION, $url);
            $this->assertStringContainsString($url, $html);
        }
    }

    /** What a search result and a shared link show, in the page's own language. */
    public function test_a_shared_link_carries_the_card_and_a_description(): void
    {
        foreach ([['/', 'en'], ['/ar', 'ar']] as [$path, $locale]) {
            $html = $this->get($path)->assertOk()->getContent() ?: '';

            $this->assertStringContainsString('/images/og-card.png', $html);
            $this->assertStringContainsString('twitter:card', $html);
            $this->assertStringContainsString(
                e(__('storefront.meta.description', [], $locale)),
                $html,
                "No description on {$path}",
            );
        }
    }
}
