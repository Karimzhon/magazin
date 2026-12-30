<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class SearchText
{
    /**
     * SQLite не умеет искать кириллицу без учёта регистра,
     * поэтому рядом с названием хранится его копия в нижнем регистре.
     */
    public static function normalize(?string $text): string
    {
        $text = mb_strtolower(trim((string) $text));
        $text = str_replace('ё', 'е', $text);

        return preg_replace('/\s+/u', ' ', $text);
    }

    /**
     * Каждое слово запроса должно встретиться в колонке, порядок не важен.
     */
    public static function whereWords(Builder $query, string $column, string $text): Builder
    {
        foreach (explode(' ', self::normalize($text)) as $word) {
            $query->whereRaw("{$column} like ? escape '!'", [self::likePattern($word)]);
        }

        return $query;
    }

    public static function likePattern(string $text): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);

        return "%{$escaped}%";
    }
}
