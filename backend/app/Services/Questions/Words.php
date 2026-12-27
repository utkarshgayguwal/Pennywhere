<?php

namespace App\Services\Questions;

use Illuminate\Support\Str;

/** Cuts text into small letters-only words, the same way for a question and for the names it can hold. */
class Words
{
    /** @return list<string> "McDonald's, 01-04-2026?" becomes ["mcdonalds", "01/04/2026"] */
    public static function of(string $text): array
    {
        $text = str_replace(["'", '’'], '', mb_strtolower($text));
        $text = preg_replace('~\b(\d{1,2})[-.](\d{1,2})[-.](\d{4})\b~', '$1/$2/$3', $text);
        // A slash stays only inside a date.
        $text = preg_replace('~(?<!\d)/|/(?!\d)|[^\p{L}\p{M}\p{N}/]+~u', ' ', $text);

        return preg_split('/\s+/', $text, flags: PREG_SPLIT_NO_EMPTY);
    }

    /**
     * "groceries" and "grocery" are one word.
     *
     * @param  list<string>  $words
     * @return list<string>
     */
    public static function stems(array $words): array
    {
        return array_map(Str::singular(...), $words);
    }
}
