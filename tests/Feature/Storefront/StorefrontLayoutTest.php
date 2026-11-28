<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * No storefront page wears the account shell.
 *
 * `resources/js/app.tsx` picks a layout by component name and falls
 * through to `AppLayout` — the signed-in area's sidebar, with Laravel's
 * Dashboard, Repository and Documentation links. A storefront page opts
 * out by being named in `storefrontPages`, and one that is forgotten
 * ships wrapped in the wrong chrome while passing every other test: the
 * props are right, the component name is right, only the clothes are
 * wrong. It happened to the contact page — see `TRAPS.md`.
 *
 * Inertia renders on the server here, so the shell is in the HTML and a
 * plain `assertDontSee` catches it. This is the regression guard for the
 * whole storefront, not one page of it.
 */
class StorefrontLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** Words that only ever appear in the starter kit's sidebar. */
    private const SHELL = ['Documentation', 'Repository'];

    public function test_no_storefront_page_is_wrapped_in_the_account_shell(): void
    {
        $product = Product::factory()->create(['slug' => 'oud-royale']);
        ProductVariant::factory()->for($product)->create(['is_active' => true]);

        $paths = [
            '/',
            '/shop',
            '/products/oud-royale',
            '/cart',
            '/about',
            '/contact',
            '/privacy',
            '/terms',
        ];

        foreach ($paths as $path) {
            foreach ([$path, '/ar'.rtrim($path, '/')] as $localised) {
                $response = $this->get($localised);

                $response->assertOk();

                foreach (self::SHELL as $word) {
                    // `assertStringNotContainsString`, not `assertDontSee`,
                    // only so the failure can carry the fix: the remedy is
                    // one line in app.tsx, and nothing else would say so.
                    $this->assertStringNotContainsString(
                        $word,
                        (string) $response->getContent(),
                        "{$localised} is wearing the account shell — add its page to `storefrontPages` in resources/js/app.tsx.",
                    );
                }
            }
        }
    }

    /**
     * The header promises nothing the shop cannot keep.
     *
     * The account icon pointed at `/login`, which is Fortify's — the shop
     * has no customer accounts and BRIEF 17 says it is guest-first. A
     * customer who followed it signed in and landed on the starter kit's
     * placeholder dashboard. The icon is out until accounts exist; the
     * `nav.account` strings stay for when they do.
     */
    public function test_the_storefront_header_offers_no_account_door(): void
    {
        foreach (['/', '/ar'] as $path) {
            $content = (string) $this->get($path)->assertOk()->getContent();

            $this->assertStringNotContainsString(
                'href="/login"',
                $content,
                "{$path} still shows the account icon — the shop has no customer accounts to send anyone to.",
            );
        }
    }

    /** The account area keeps the shell it is for. */
    public function test_the_account_area_still_has_its_shell(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Documentation');
    }
}
