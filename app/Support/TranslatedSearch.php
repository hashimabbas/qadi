<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
use InvalidArgumentException;

/**
 * Case-insensitive search across translatable (JSON) columns.
 *
 * MySQL stores JSON with a binary collation, so a plain `LIKE '%rose%'`
 * against such a column never matches "Rose" — while the rest of the
 * schema is `utf8mb4_0900_ai_ci` and does match case-insensitively, which
 * makes the difference easy to miss. SQLite, which the test suite runs
 * on, draws no such distinction and matches either way, so this would
 * only ever have broken in production.
 *
 * Casting to CHAR and lowering both sides behaves identically on both
 * engines. It cannot use an index, but a catalogue of this size is
 * nowhere near needing one; when it is, the answer is a search index
 * rather than a cleverer LIKE.
 */
class TranslatedSearch
{
    /**
     * The searchable columns, each mapped to its own literal SQL.
     *
     * An allowlist rather than string interpolation: the column name can
     * never reach the query from user input, whatever a caller passes.
     */
    private const SQL = [
        'name' => 'lower(cast(name as char)) like ?',
        'tagline' => 'lower(cast(tagline as char)) like ?',
        'description' => 'lower(cast(description as char)) like ?',
    ];

    /**
     * Adds an OR-group matching `$term` against any of `$columns`.
     *
     * @param  list<string>  $columns
     */
    public static function apply(Builder $query, array $columns, string $term): void
    {
        $needle = '%'.mb_strtolower(trim($term)).'%';

        $query->where(function (Builder $group) use ($columns, $needle): void {
            foreach ($columns as $column) {
                if (! array_key_exists($column, self::SQL)) {
                    throw new InvalidArgumentException(
                        "[{$column}] is not a searchable translated column.",
                    );
                }

                match ($column) {
                    'name' => $group->orWhereRaw(self::SQL['name'], [$needle]),
                    'tagline' => $group->orWhereRaw(self::SQL['tagline'], [$needle]),
                    'description' => $group->orWhereRaw(self::SQL['description'], [$needle]),
                };
            }
        });
    }
}
