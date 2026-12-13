<?php

declare(strict_types=1);

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The address of a picture, with the original standing in for a size that
 * has not been made yet.
 *
 * A product's `card` and `full` conversions are queued: they are the two
 * expensive ones, and making them while a member of staff waits on the
 * save button is worse than making them a moment later. The cost is that
 * between the upload and the worker picking the job up — or forever, on a
 * machine where no worker is running — `getUrl('full')` names a file that
 * is not there, and the storefront shows a hole where the bottle should
 * be. That is exactly how the first gallery image vanished from
 * `/products/oud-royale` while its thumbnails, which are unqueued,
 * rendered fine.
 *
 * So: ask for the conversion only once it exists. The original is heavier
 * than it needs to be, which is the right way round — a slow picture
 * beats a missing one, and the next page view serves the light one.
 */
class MediaUrl
{
    public static function for(Media $media, string $conversion): string
    {
        return $media->hasGeneratedConversion($conversion)
            ? $media->getUrl($conversion)
            : $media->getUrl();
    }
}
