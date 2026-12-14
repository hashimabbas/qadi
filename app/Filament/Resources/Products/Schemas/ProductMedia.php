<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

/**
 * Image uploads for a product, kept separate from the form so the two
 * collections' rules (types, sizes, conversions) live in one place.
 */
class ProductMedia
{
    /** Accepted upload formats, mirroring the model's media collections. */
    private const IMAGE_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/avif',
    ];

    /**
     * Every uploader below is pinned to the `public` disk.
     *
     * Filament does not ask media-library where to put a file. A
     * `SpatieMediaLibraryFileUpload` with no `disk()` falls back to
     * `config('filament.default_filesystem_disk')`, which is
     * `env('FILESYSTEM_DISK', 'local')` — and `local` is
     * `storage/app/private`, which no URL can reach. Media-library's own
     * default is `public`, so seeded images landed correctly and every
     * image staff uploaded landed somewhere the storefront answers 403
     * for. Pinned here rather than by changing the Filament default,
     * because that default also places exports, and an export of orders
     * carries customer addresses — it belongs on a private disk.
     */
    private const DISK = 'public';

    public static function gallery(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('gallery')
            ->hiddenLabel()
            ->disk(self::DISK)
            ->collection('gallery')
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->image()
            ->imageEditor()
            ->acceptedFileTypes(self::IMAGE_TYPES)
            // Neither how many nor how large is capped here: the client
            // asked for both limits gone, and what a fragrance needs —
            // eight angles, a full-resolution retouch — is their business.
            // PHP still refuses anything over `upload_max_filesize`, and
            // the accepted types still reject a RAW file.
            ->conversion('thumb')
            ->panelLayout('grid');
    }

    /**
     * The same bottle inside the presentation box.
     *
     * Optional on purpose: a fragrance sold bare has no box image and no
     * box price, and the storefront then offers no box at all.
     */
    public static function box(): SpatieMediaLibraryFileUpload
    {
        return self::single('box');
    }

    /** A spare slot — a detail shot, the cap, the box open. Optional. */
    public static function extra(): SpatieMediaLibraryFileUpload
    {
        return self::single('extra');
    }

    private static function single(string $collection): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($collection)
            ->hiddenLabel()
            ->disk(self::DISK)
            ->collection($collection)
            ->image()
            ->imageEditor()
            ->acceptedFileTypes(self::IMAGE_TYPES)
            ->conversion('thumb');
    }

    public static function banner(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('banner')
            ->hiddenLabel()
            ->disk(self::DISK)
            ->collection('banner')
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatios(['21:9', '16:9'])
            ->acceptedFileTypes(self::IMAGE_TYPES);
    }
}
