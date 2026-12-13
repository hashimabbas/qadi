<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use GdImage;
use RuntimeException;

/**
 * Draws a picture for each of the ten notes the demo catalogue ships with.
 *
 * The house has no photography of its raw materials, and stock photographs
 * carry a licence the client has not agreed to — so these are generated
 * instead: an abstract of the material in its own colour over midnight
 * navy, in the one palette the rest of the storefront uses. They read as
 * house furniture rather than as borrowed pictures, and staff replace any
 * of them with a real photograph at `/admin/fragrance-notes`.
 *
 * Drawn at twice the final size and scaled down: GD antialiases lines but
 * not arcs or polygons, and the downscale smooths what it cannot.
 */
class NoteArt
{
    /** The working canvas. Twice `SIZE`, for the antialiasing. */
    private const WORK = 1600;

    /** What is written out — enough for the 640px `card` conversion. */
    private const SIZE = 800;

    private const MIDNIGHT = [5, 13, 52];

    /**
     * Each note's own colour and the shape that stands for it.
     *
     * @var array<string, array{colour: array{int, int, int}, motif: string}>
     */
    private const NOTES = [
        'amber' => ['colour' => [178, 113, 42], 'motif' => 'resin'],
        'bergamot' => ['colour' => [159, 180, 60], 'motif' => 'citrus'],
        'black-pepper' => ['colour' => [124, 118, 128], 'motif' => 'beads'],
        'cambodian-oud' => ['colour' => [122, 66, 38], 'motif' => 'grain'],
        'damask-rose' => ['colour' => [180, 80, 106], 'motif' => 'petals'],
        'lychee' => ['colour' => [203, 95, 113], 'motif' => 'berry'],
        'saffron' => ['colour' => [201, 85, 31], 'motif' => 'threads'],
        'sandalwood' => ['colour' => [176, 136, 88], 'motif' => 'grain'],
        'vanilla' => ['colour' => [217, 192, 138], 'motif' => 'pod'],
        'white-musk' => ['colour' => [207, 214, 228], 'motif' => 'orbs'],
    ];

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::NOTES);
    }

    public static function knows(string $slug): bool
    {
        return isset(self::NOTES[$slug]);
    }

    /** Writes the note's picture as a PNG and returns the path given. */
    public static function render(string $slug, string $path): string
    {
        if (! self::knows($slug)) {
            throw new RuntimeException("No artwork is defined for the note [{$slug}].");
        }

        [$colour, $motif] = [self::NOTES[$slug]['colour'], self::NOTES[$slug]['motif']];

        // Seeded from the slug so the same note is drawn the same way on
        // every machine — the scatter is varied, not random.
        mt_srand(crc32($slug));

        $image = self::background($colour);

        imagealphablending($image, true);
        // Deliberately NOT imageantialias(): GD's antialiased line ignores
        // imagesetthickness and draws one pixel, which turned the wood
        // grain and the saffron threads into cobwebs. The halving at the
        // end does the smoothing instead.

        match ($motif) {
            'citrus' => self::citrus($image, $colour),
            'petals' => self::petals($image, $colour),
            'grain' => self::grain($image, $colour),
            'threads' => self::threads($image, $colour),
            'pod' => self::pod($image, $colour),
            'orbs' => self::orbs($image, $colour),
            'beads' => self::beads($image, $colour),
            'berry' => self::berry($image, $colour),
            'resin' => self::resin($image, $colour),
        };

        $final = imagescale($image, self::SIZE, self::SIZE, IMG_BICUBIC);
        imagedestroy($image);

        if ($final === false || ! imagepng($final, $path, 6)) {
            throw new RuntimeException("Could not write the artwork for [{$slug}].");
        }

        imagedestroy($final);
        mt_srand();

        return $path;
    }

    /**
     * Midnight navy lit from the middle by the material's own colour, and
     * darkened towards the corners so the circular frame the storefront
     * crops it into does not cut through a bright edge.
     *
     * Computed small and scaled up: 200×200 pixels of PHP arithmetic
     * instead of 2.5 million, and the upscale is the blur.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function background(array $colour): GdImage
    {
        $small = self::canvas(200);
        $centre = 100.0;

        for ($x = 0; $x < 200; $x++) {
            for ($y = 0; $y < 200; $y++) {
                $distance = sqrt(($x - $centre) ** 2 + ($y - $centre) ** 2) / $centre;
                $glow = max(0.0, 1.0 - $distance) ** 2.2 * 0.55;
                $vignette = 1.0 - min(1.0, $distance) * 0.35;

                $pixel = imagecolorallocate(
                    $small,
                    self::channel((self::MIDNIGHT[0] + ($colour[0] - self::MIDNIGHT[0]) * $glow) * $vignette),
                    self::channel((self::MIDNIGHT[1] + ($colour[1] - self::MIDNIGHT[1]) * $glow) * $vignette),
                    self::channel((self::MIDNIGHT[2] + ($colour[2] - self::MIDNIGHT[2]) * $glow) * $vignette),
                );

                imagesetpixel($small, $x, $y, $pixel === false ? 0 : $pixel);
            }
        }

        $full = imagescale($small, self::WORK, self::WORK, IMG_BICUBIC);
        imagedestroy($small);

        if ($full === false) {
            throw new RuntimeException('Could not scale the artwork background.');
        }

        return $full;
    }

    private static function canvas(int $size): GdImage
    {
        $image = imagecreatetruecolor(max(1, $size), max(1, $size));

        if ($image === false) {
            throw new RuntimeException('GD could not allocate the artwork canvas.');
        }

        return $image;
    }

    /* ---------------------------------------------------------------- */
    /* Motifs. Every coordinate is in WORK units; the centre is 800,800. */
    /* ---------------------------------------------------------------- */

    /**
     * A cut citrus: rind, segment walls, pith.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function citrus(GdImage $image, array $colour): void
    {
        $rind = self::tint($image, $colour, 1.0, 58);
        $flesh = self::tint($image, $colour, 1.25, 86);

        imagesetthickness($image, 16);
        imagearc($image, 800, 800, 1180, 1180, 0, 360, $rind);
        imagearc($image, 800, 800, 1040, 1040, 0, 360, $flesh);

        imagesetthickness($image, 9);

        for ($segment = 0; $segment < 9; $segment++) {
            $angle = $segment * (M_PI * 2 / 9);

            imageline(
                $image,
                (int) (800 + cos($angle) * 90),
                (int) (800 + sin($angle) * 90),
                (int) (800 + cos($angle) * 500),
                (int) (800 + sin($angle) * 500),
                $flesh,
            );
        }

        imagefilledellipse($image, 800, 800, 150, 150, self::tint($image, $colour, 1.4, 74));
        imagesetthickness($image, 1);
    }

    /**
     * Rings of petals, widest outside.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function petals(GdImage $image, array $colour): void
    {
        foreach ([[560, 9, 0.0, 52], [380, 7, 0.4, 68], [220, 5, 0.9, 84]] as [$radius, $count, $offset, $alpha]) {
            $petal = self::tint($image, $colour, 1.1, $alpha);

            for ($i = 0; $i < $count; $i++) {
                $angle = $offset + $i * (M_PI * 2 / $count);

                self::rotatedEllipse(
                    $image,
                    800 + cos($angle) * $radius * 0.55,
                    800 + sin($angle) * $radius * 0.55,
                    $radius * 0.62,
                    $radius * 0.34,
                    $angle,
                    $petal,
                );
            }
        }

        imagefilledellipse($image, 800, 800, 180, 180, self::tint($image, $colour, 1.35, 70));
    }

    /**
     * Wood: streaks of grain drifting down the frame.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function grain(GdImage $image, array $colour): void
    {
        for ($streak = 0; $streak < 13; $streak++) {
            $x = 120 + $streak * 120 + mt_rand(-40, 40);
            $sway = mt_rand(60, 190);
            $phase = mt_rand(0, 628) / 100;

            imagesetthickness($image, mt_rand(26, 74));
            $ink = self::tint($image, $colour, mt_rand(85, 130) / 100, mt_rand(58, 86));

            for ($y = -20; $y < 1620; $y += 14) {
                imageline(
                    $image,
                    (int) ($x + sin($y / 420 + $phase) * $sway),
                    $y,
                    (int) ($x + sin(($y + 14) / 420 + $phase) * $sway),
                    $y + 14,
                    $ink,
                );
            }
        }

        imagesetthickness($image, 1);
    }

    /**
     * Saffron: a few fine stigmas thrown across the frame.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function threads(GdImage $image, array $colour): void
    {
        for ($thread = 0; $thread < 11; $thread++) {
            $startX = mt_rand(200, 1400);
            $startY = mt_rand(300, 1300);
            $angle = mt_rand(0, 628) / 100;
            $length = mt_rand(500, 820);
            $curl = mt_rand(-120, 120) / 100;

            imagesetthickness($image, mt_rand(20, 34));
            $ink = self::tint($image, $colour, mt_rand(95, 135) / 100, mt_rand(38, 72));

            $x = $startX;
            $y = $startY;

            // Short steps on purpose: a thick GD line has butt ends, so a
            // path drawn in long segments shows a staircase at every bend.
            for ($step = 0; $step < $length; $step += 10) {
                $nextAngle = $angle + sin($step / 180) * $curl;
                $nextX = $x + cos($nextAngle) * 10;
                $nextY = $y + sin($nextAngle) * 10;

                imageline($image, (int) $x, (int) $y, (int) $nextX, (int) $nextY, $ink);

                [$x, $y] = [$nextX, $nextY];
            }
        }

        imagesetthickness($image, 1);
    }

    /**
     * Vanilla: slim pods crossing.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function pod(GdImage $image, array $colour): void
    {
        foreach ([[-0.55, -120, 1.0, 62], [-0.35, 60, 1.15, 78], [-0.75, 220, 0.9, 50]] as [$angle, $offset, $shade, $alpha]) {
            self::rotatedEllipse(
                $image,
                800 + $offset * 0.6,
                800 + $offset,
                620,
                74,
                $angle,
                self::tint($image, $colour, $shade, $alpha),
            );
        }

        // Seeds: the dark specks a split pod shows.
        $seed = self::tint($image, self::MIDNIGHT, 1.6, 70);

        for ($i = 0; $i < 26; $i++) {
            $along = mt_rand(-520, 520);
            imagefilledellipse(
                $image,
                (int) (800 + cos(-0.35) * $along + mt_rand(-26, 26)),
                (int) (860 + sin(-0.35) * $along + mt_rand(-26, 26)),
                mt_rand(10, 20),
                mt_rand(10, 20),
                $seed,
            );
        }
    }

    /**
     * Musk: overlapping haloes, nothing with an edge.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function orbs(GdImage $image, array $colour): void
    {
        for ($orb = 0; $orb < 9; $orb++) {
            $radius = mt_rand(220, 620);

            imagefilledellipse(
                $image,
                mt_rand(280, 1320),
                mt_rand(280, 1320),
                $radius,
                $radius,
                self::tint($image, $colour, mt_rand(80, 115) / 100, mt_rand(92, 110)),
            );
        }
    }

    /**
     * Peppercorns: scattered, each catching one point of light.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function beads(GdImage $image, array $colour): void
    {
        for ($bead = 0; $bead < 17; $bead++) {
            $x = mt_rand(220, 1380);
            $y = mt_rand(220, 1380);
            $radius = mt_rand(120, 230);

            imagefilledellipse($image, $x, $y, $radius, $radius, self::tint($image, $colour, 0.8, mt_rand(45, 78)));
            imagefilledellipse(
                $image,
                (int) ($x - $radius * 0.22),
                (int) ($y - $radius * 0.22),
                (int) ($radius * 0.3),
                (int) ($radius * 0.3),
                self::tint($image, $colour, 1.5, 60),
            );
        }
    }

    /**
     * Lychee: a small cluster of fruit.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function berry(GdImage $image, array $colour): void
    {
        foreach ([[640, 700, 520], [980, 820, 460], [790, 1080, 420]] as [$x, $y, $radius]) {
            imagefilledellipse($image, $x, $y, $radius, $radius, self::tint($image, $colour, 1.0, 58));
            imagefilledellipse(
                $image,
                (int) ($x - $radius * 0.18),
                (int) ($y - $radius * 0.2),
                (int) ($radius * 0.34),
                (int) ($radius * 0.34),
                self::tint($image, $colour, 1.45, 72),
            );
        }
    }

    /**
     * Amber: a resin drop, lit through in layers.
     *
     * @param  array{int, int, int}  $colour
     */
    private static function resin(GdImage $image, array $colour): void
    {
        foreach ([[1180, 0.72, 56], [900, 0.78, 66], [620, 0.84, 74], [340, 0.9, 80]] as [$width, $squash, $alpha]) {
            self::rotatedEllipse(
                $image,
                800,
                820,
                $width / 2,
                $width * $squash / 2,
                0.2,
                self::tint($image, $colour, 1.0 + (1180 - $width) / 1400, $alpha),
            );
        }
    }

    /* ---------------------------------------------------------------- */

    /**
     * GD only fills axis-aligned ellipses, and a petal has to lean — so
     * this walks the ellipse and fills the polygon it traces.
     */
    private static function rotatedEllipse(
        GdImage $image,
        float $cx,
        float $cy,
        float $rx,
        float $ry,
        float $angle,
        int $colour,
    ): void {
        $points = [];

        for ($step = 0; $step < 64; $step++) {
            $t = $step * (M_PI * 2 / 64);
            $x = $rx * cos($t);
            $y = $ry * sin($t);

            $points[] = (int) ($cx + $x * cos($angle) - $y * sin($angle));
            $points[] = (int) ($cy + $x * sin($angle) + $y * cos($angle));
        }

        imagefilledpolygon($image, $points, $colour);
    }

    /**
     * The material's colour, lightened or darkened by `$shade` and laid on
     * at `$alpha` (GD's scale: 0 opaque, 127 invisible).
     *
     * @param  array{int, int, int}  $colour
     */
    private static function tint(GdImage $image, array $colour, float $shade, int $alpha): int
    {
        $allocated = imagecolorallocatealpha(
            $image,
            self::channel($colour[0] * $shade),
            self::channel($colour[1] * $shade),
            self::channel($colour[2] * $shade),
            max(0, min(127, $alpha)),
        );

        return $allocated === false ? 0 : $allocated;
    }

    /**
     * A colour channel GD will accept: whole, and inside 0–255.
     *
     * @return int<0, 255>
     */
    private static function channel(float $value): int
    {
        return (int) max(0, min(255, (int) $value));
    }
}
