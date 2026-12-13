<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // The suite peaks at ~134 MB, and php.ini here allows 128 — so a
        // run died mid-test the day an image was added to the fixtures,
        // with a fatal error rather than a failure. `artisan test` spawns
        // PHPUnit as a child process and passes no PHP flags to it, so
        // `php -d memory_limit=...` on the gate reaches nothing; the limit
        // has to be raised from inside the process. The same 128 MB
        // default is what `composer types:check` works around.
        ini_set('memory_limit', '512M');

        parent::setUp();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * The markup a visitor actually sees, with every `<script>` block cut out.
     *
     * `assertSee` searches the whole response, and every storefront page
     * carries the entire `lang/{locale}/storefront.php` group as JSON
     * inside `<script data-page="app">` — that is how React gets its
     * words. So `assertSee('View bag')` passes on every page in the shop,
     * and `assertDontSee('View bag')` fails on every page in the shop,
     * neither of them telling you anything about what was rendered.
     *
     * It is not a hypothetical: it was found writing the first test that
     * asked whether a string reached the screen. Use this for any
     * assertion about a visible word. See `docs/TRAPS.md`.
     */
    protected function rendered(TestResponse $response): string
    {
        return (string) preg_replace(
            '#<script\b[^>]*>.*?</script>#is',
            '',
            $response->getContent() ?: '',
        );
    }
}
