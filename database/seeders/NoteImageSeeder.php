<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FragranceNote;
use Database\Seeders\Support\NoteArt;
use Illuminate\Database\Seeder;

/**
 * Gives the ten notes of the demo catalogue a picture apiece.
 *
 * Idempotent, and deliberately careful about it: a note that already has
 * an image is left exactly as it is, so running the seeders again on a
 * machine where staff have uploaded a real photograph does not quietly
 * paint over their work. Pass `--force-art` to replace them anyway.
 */
class NoteImageSeeder extends Seeder
{
    public function run(): void
    {
        $replace = in_array('--force-art', $_SERVER['argv'] ?? [], strict: true);

        foreach (NoteArt::slugs() as $slug) {
            $note = FragranceNote::query()->where('slug', $slug)->first();

            if ($note === null) {
                continue;
            }

            if ($note->hasMedia('image') && ! $replace) {
                continue;
            }

            // Drawn into the system temp directory and moved from there by
            // the media library, so no generated file is left in the repo.
            $path = tempnam(sys_get_temp_dir(), 'qadi-note').'.png';

            NoteArt::render($slug, $path);

            $note->addMedia($path)
                ->usingFileName("{$slug}.png")
                ->toMediaCollection('image');

            $this->command?->info("Drew the {$slug} note.");
        }
    }
}
