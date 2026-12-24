<?php

namespace App\Support;

class NameSearch
{
    public static function normalize(string $term): string
    {
        return preg_replace('/\s+/u', ' ', trim($term)) ?? trim($term);
    }

    /** Match every name fragment, regardless of spacing or database collation. Column names are trusted code constants. */
    public static function orWhere($query, array $columns, string $term): void
    {
        $tokens = preg_split('/\s+/u', self::normalize($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($tokens === []) return;

        $expression = 'LOWER(CONCAT_WS(\' \', '.implode(', ', array_map(
            fn (string $column) => "NULLIF(TRIM({$column}), '')", $columns
        )).'))';

        $pattern = '%'.implode('%', array_map(
            fn (string $token) => addcslashes(mb_strtolower($token), '\\%_'), $tokens
        )).'%';
        $query->orWhereRaw($expression.' LIKE ?', [$pattern]);
    }
}
