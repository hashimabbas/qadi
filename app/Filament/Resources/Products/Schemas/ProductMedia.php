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

    public static function gallery(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('gallery')
            ->hiddenLabel()
            ->collection('gallery')
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->image()
            ->imageEditor()
            ->acceptedFileTypes(self::IMAGE_TYPES)
            // 8 MB: large enough for a retouched bottle shot, small enough
            // that a mis-dropped RAW file is rejected rather than queued.
            ->maxSize(8 * 1024)
            ->maxFiles(12)
            ->conversion('thumb')
            ->panelLayout('grid');
    }

    public static function banner(): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make('banner')
            ->hiddenLabel()
            ->collection('banner')
            ->image()
            ->imageEditor()
            ->imageEditorAspectRatios(['21:9', '16:9'])
            ->acceptedFileTypes(self::IMAGE_TYPES)
            ->maxSize(8 * 1024);
    }
}
