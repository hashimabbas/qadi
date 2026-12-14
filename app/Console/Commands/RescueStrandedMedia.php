<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Moves pictures that were stored on a private disk onto the public one.
 *
 * Filament never asked media-library where a file belongs: an uploader
 * with no explicit disk fell back to `filament.default_filesystem_disk`,
 * which is `env('FILESYSTEM_DISK', 'local')` — `storage/app/private`.
 * Nothing serves that path, so every image staff uploaded answered 403
 * while the seeded ones, which took media-library's own `public`
 * default, were fine. The uploaders are pinned now; this repairs the
 * rows written before they were.
 *
 * Idempotent: a row already on the public disk is left alone, and a row
 * whose original file has gone is reported rather than touched.
 */
class RescueStrandedMedia extends Command
{
    protected $signature = 'qadi:rescue-media {--dry-run : List what would move and change nothing}';

    protected $description = 'Move media stored on a private disk onto the public disk and rebuild its conversions';

    public function handle(): int
    {
        $public = config('media-library.disk_name');

        $stranded = Media::query()
            ->where('disk', '!=', $public)
            ->orderBy('id')
            ->get();

        if ($stranded->isEmpty()) {
            $this->info('Nothing stranded — every picture is already on the public disk.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $moved = 0;

        foreach ($stranded as $media) {
            $from = $media->disk;
            $relative = $media->id.'/'.$media->file_name;

            if (! Storage::disk($from)->exists($relative)) {
                $this->warn("#{$media->id} {$media->file_name}: original missing on '{$from}', skipped.");

                continue;
            }

            $this->line("#{$media->id} {$media->file_name}: {$from} -> {$public}");

            if ($dryRun) {
                continue;
            }

            // Streamed rather than read whole: the client uploads
            // full-resolution retouches, and one of those does not need
            // to sit in memory to change disks.
            Storage::disk($public)->writeStream(
                $relative,
                Storage::disk($from)->readStream($relative),
            );

            $media->disk = $public;
            $media->conversions_disk = $public;
            // The old conversions sat beside the old original; they are
            // rebuilt below rather than copied, so none is claimed until
            // it exists.
            $media->generated_conversions = [];
            $media->save();

            // Only the original moves. The private copy is left where it
            // is for a human to delete once the storefront is seen to be
            // serving the picture -- a failed move must not lose the file.
            $moved++;
        }

        if ($dryRun) {
            $this->info("Dry run: {$stranded->count()} row(s) would move.");

            return self::SUCCESS;
        }

        $this->info("Moved {$moved} picture(s). Rebuilding conversions...");

        $this->call('media-library:regenerate');

        $this->info('Done. Check the storefront, then delete storage/app/private by hand.');

        return self::SUCCESS;
    }
}
