<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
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
