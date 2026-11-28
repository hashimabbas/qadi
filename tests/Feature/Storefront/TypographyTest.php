<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Arabic is set in Cairo, and the browser is actually given a Cairo that
 * can draw it.
 *
 * Two separate things have to be true, and both were false at once: the
 * font stacks have to name Cairo, and the font the page downloads has to
 * carry Arabic glyphs. The Vite font plugin defaults to `['latin']`, so
 * the shop was serving a Cairo with no Arabic in it while every stack
 * pointed at it — Arabic fell through to whatever sans the reader's
 * operating system supplies. Nothing on the page looks broken when that
 * happens, which is why it needs a test.
 */
class TypographyTest extends TestCase
{
    use RefreshDatabase;

    /** The Arabic block, enough of it to prove the subset is there. */
    private const ARABIC_RANGE = 'U+0600-06FF';

    public function test_the_page_is_served_a_cairo_that_can_draw_arabic(): void
    {
        $html = (string) $this->get('/ar')->getContent();

        $faces = array_filter(
            // Each `@font-face { ... }` the `@fonts` directive emitted.
            preg_split('/(?=@font-face)/', $html) ?: [],
            fn (string $block): bool => str_starts_with($block, '@font-face')
                && str_contains($block, '"Cairo"'),
        );

        $this->assertNotEmpty($faces, 'No Cairo @font-face is being served at all.');

        $arabic = array_filter(
            $faces,
            fn (string $face): bool => str_contains($face, self::ARABIC_RANGE),
        );

        $this->assertNotEmpty(
            $arabic,
            'Cairo is served without its Arabic subset — add '
            ."subsets: ['arabic', 'latin'] to the bunny('Cairo') entry in vite.config.ts.",
        );
    }

    /**
     * Every stack names Cairo, not only the Arabic one.
     *
     * A Tailwind font utility sits in the utilities layer and outranks
     * the base-layer `:lang(ar)` rule, so an element carrying
     * `font-sans` or `font-display` never reaches `--font-arabic`. The
     * browser falls back per glyph instead, which only works if Cairo is
     * in the stack that won. Reading the stylesheet is the only way to
     * see this from a test — the cascade itself needs a browser.
     */
    public function test_cairo_is_in_every_font_stack(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        foreach (['--font-sans', '--font-display', '--font-arabic'] as $stack) {
            $declaration = $this->declaration($css, $stack);

            $this->assertStringContainsString(
                "'Cairo'",
                $declaration,
                "{$stack} does not name Cairo, so Arabic set with it falls to a system font.",
            );
        }

        // And on an element that is simply Arabic, Cairo comes first.
        $this->assertStringStartsWith(
            "'Cairo'",
            trim($this->declaration($css, '--font-arabic')),
        );
    }

    /**
     * GE SS is the brand book's licensed face and its files are not in
     * the project. Naming it would quietly hand the page to a private
     * copy installed on one visitor's machine while everyone else read
     * Cairo — two different shops, and no way to tell from here.
     */
    public function test_the_unlicensed_face_is_not_named_in_a_stack(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertStringNotContainsString(
            "'GE SS",
            $this->declaration($css, '--font-arabic'),
        );
    }

    /** The value of one custom property, without its name or semicolon. */
    private function declaration(string $css, string $property): string
    {
        preg_match('/'.preg_quote($property, '/').':\s*([^;]+);/', $css, $matches);

        $this->assertNotEmpty($matches, "{$property} is not declared in app.css.");

        return trim((string) preg_replace('/\s+/', ' ', $matches[1]));
    }
}
