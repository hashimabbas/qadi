<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills a blank `slug` from the record's English name on create, and
 * guarantees uniqueness by appending a counter.
 *
 * It lives on the model rather than in the admin form so seeders, imports
 * and tests all get the same slugs, and it only ever fills a blank one:
 * an existing slug is a published URL and is never rewritten behind the
 * editor's back.
 */
trait HasAutoSlug
{
    protected static function bootHasAutoSlug(): void
    {
        static::creating(function (self $model): void {
            if (filled($model->slug)) {
                return;
            }

            $model->slug = $model->generateUniqueSlug($model->slugSource());
        });
    }

    /**
     * The text a slug is derived from. English is preferred because URLs
     * stay readable and portable; Arabic is used when no English name was
     * entered, and a transliteration-free Arabic slug is still valid UTF-8.
     */
    protected function slugSource(): string
    {
        $name = $this->getTranslations('name');

        return $name['en'] ?? $name['ar'] ?? '';
    }

    protected function generateUniqueSlug(string $source): string
    {
        $base = Str::slug($source);

        if ($base === '') {
            $base = Str::lower(class_basename(static::class));
        }

        $slug = $base;
        $suffix = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
