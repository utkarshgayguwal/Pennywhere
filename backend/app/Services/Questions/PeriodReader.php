<?php

namespace App\Services\Questions;

use App\Services\Reports\Period;
use Carbon\CarbonImmutable;

/**
 * Finds periods such as "last month", "March", "Jan to Mar 2026" or "12/06/2026" in the words of a question.
 */
class PeriodReader
{
    private const string MONTH = '(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)';

    private const string YEAR = '(20\d\d)';

    private const array MONTHS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    private const array NUMBERS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10, 'twelve' => 12];

    /** Whether a word can be part of a period, so that it is not taken for a name. */
    public static function isPeriodWord(string $word): bool
    {
        return preg_match('~^(?:'.self::MONTH.'|\d[\d/]*|today|yesterday|this|last|previous|past|current|financial|days?|weeks?|months?|quarters?|years?|all|time|ever|so|far|since|between|till|until)$~', $word) === 1;
    }

    /**
     * @param  list<string>  $words
     * @param  bool  $withRanges  whether "March to April" is one period. In "compare March to April" it is two.
     * @return array{list<Period>, list<string>} the periods, and the words that are not about time
     */
    public function read(array $words, bool $withRanges): array
    {
        // "this and last month" names two.
        $text = preg_replace('/\b(this|last) and (this|last) (week|month|quarter|year)\b/', '$1 $3 and $2 $3', implode(' ', $words));
        $words = $text === '' ? [] : explode(' ', $text);
        $periods = $left = [];

        for ($i = 0; $i < count($words); $i += $length) {
            $rest = implode(' ', array_slice($words, $i));
            [$period, $length] = ($withRanges ? $this->range($rest) : null) ?? $this->since($rest) ?? $this->single($rest) ?? [null, 0];

            if ($period !== null) {
                $periods[] = $period;
            } elseif (preg_match('/^(all time|so far|ever)\b/', $rest, $match)) {
                $length = $this->wordsIn($match[0]);
            } else {
                $left[] = $words[$i];
                $length = 1;
            }
        }

        return [$periods, $left];
    }

    /** @return array{Period, int}|null the period the text starts with, and how many words it takes */
    private function range(string $text): ?array
    {
        if (! preg_match('/^(from |between )?/', $text, $match)) {
            return null;
        }

        $joins = $match[0] === 'between ' ? '(?:and|to)' : '(?:to|till|until)';
        $start = $this->point(substr($text, strlen($match[0])));

        if ($start === null || ! preg_match("/^ {$joins} /", $start['rest'], $join)) {
            return null;
        }

        $end = $this->point(substr($start['rest'], strlen($join[0])));

        if ($end === null) {
            return null;
        }

        // A year that is named once counts for both ends: "Nov to Feb 2026" starts in 2025.
        if ($end['year'] === null && $start['year'] !== null) {
            $to = $this->periodOf([...$end, 'year' => $start['year']]);
            $from = $this->periodOf($start);
            $to = $to !== null && $from !== null && $to->to < $from->from ? $this->periodOf([...$end, 'year' => $start['year'] + 1]) : $to;
        } else {
            $to = $this->periodOf($end);
            $from = $to === null ? null : $this->periodOf([...$start, 'year' => $start['year'] ?? $to->to->year]);
            $from = $from !== null && $start['year'] === null && $from->from > $to->to ? $this->periodOf([...$start, 'year' => $to->to->year - 1]) : $from;
        }

        return $from === null || $to === null || $from->from > $to->to
            ? null
            : [Period::between($from->dates()[0], $to->dates()[1]), $this->wordsIn($text) - $this->wordsIn($end['rest'])];
    }

    /** @return array{Period, int}|null */
    private function since(string $text): ?array
    {
        $found = str_starts_with($text, 'since ') ? $this->single(substr($text, 6)) : null;

        return $found === null || $found[0]->from > Period::today() ? null : [Period::until($found[0]->dates()[0]), $found[1] + 1];
    }

    /** @return array{Period, int}|null */
    private function single(string $text): ?array
    {
        $today = Period::today();
        $between = fn (CarbonImmutable $from, CarbonImmutable $to) => Period::between($from->toDateString(), $to->toDateString());

        if (preg_match('/^(today|yesterday)\b/', $text, $match)) {
            $day = $match[1] === 'today' ? $today : $today->subDay();

            return [$between($day, $day), 1];
        }

        if (preg_match('/^(this|current|last|previous) (week|month|quarter|financial year|year)\b/', $text, $match)) {
            $back = in_array($match[1], ['this', 'current'], true) ? 0 : 1;

            return [$this->units($match[2], $back, 1), $this->wordsIn($match[0])];
        }

        if (preg_match('/^(?:last|previous|past) (\d{1,3}|'.implode('|', array_keys(self::NUMBERS)).') (day|week|month|quarter|year)s?\b/', $text, $match)) {
            $count = self::NUMBERS[$match[1]] ?? (int) $match[1];

            return $count === 0 ? null : [
                // Days end with today. Whole months end before this one, as in "last month".
                $match[2] === 'day' ? $between($today->subDays($count - 1), $today) : $this->units($match[2], $count, $count),
                $this->wordsIn($match[0]),
            ];
        }

        $point = $this->point($text);
        $period = $point === null ? null : $this->periodOf($point);

        return $period === null ? null : [$period, $this->wordsIn($text) - $this->wordsIn($point['rest'])];
    }

    /** Whole weeks, months, quarters or years, starting some of them ago. */
    private function units(string $unit, int $back, int $count): Period
    {
        $today = Period::today();
        $from = match ($unit) {
            'week' => $today->startOfWeek(CarbonImmutable::MONDAY)->subWeeks($back),
            'month' => $today->startOfMonth()->subMonths($back),
            'quarter' => $today->startOfQuarter()->subMonths($back * 3),
            'year' => $today->startOfYear()->subYears($back),
            // In India it runs from April to March.
            'financial year' => $today->startOfMonth()->subMonths(($today->month + 8) % 12)->subYears($back),
        };
        $next = match ($unit) {
            'week' => $from->addWeeks($count),
            'month' => $from->addMonths($count),
            'quarter' => $from->addMonths($count * 3),
            default => $from->addYears($count),
        };

        return Period::between($from->toDateString(), $next->subDay()->toDateString());
    }

    /** @return array{year: ?int, month: ?int, day: ?int, rest: string}|null a day, month or year as it was written, and the text after it */
    private function point(string $text): ?array
    {
        $month = fn (string $name) => (int) array_search(substr($name, 0, 3), self::MONTHS, true) + 1;
        $found = match (true) {
            preg_match('~^(\d{1,2})/(\d{1,2})/'.self::YEAR.'(?= |$)~', $text, $match) === 1 => [(int) $match[3], (int) $match[2], (int) $match[1]],
            preg_match('/^(\d{1,2})(?:st|nd|rd|th)? '.self::MONTH.'(?: '.self::YEAR.')?(?= |$)/', $text, $match) === 1 => [isset($match[3]) ? (int) $match[3] : null, $month($match[2]), (int) $match[1]],
            preg_match('/^'.self::MONTH.' (\d{1,2})(?:st|nd|rd|th)?(?: '.self::YEAR.')?(?= |$)/', $text, $match) === 1 => [isset($match[3]) ? (int) $match[3] : null, $month($match[1]), (int) $match[2]],
            preg_match('/^'.self::MONTH.'(?: '.self::YEAR.')?(?= |$)/', $text, $match) === 1 => [isset($match[2]) ? (int) $match[2] : null, $month($match[1]), null],
            preg_match('/^'.self::YEAR.'(?= |$)/', $text, $match) === 1 => [(int) $match[1], null, null],
            default => null,
        };

        return $found === null ? null : ['year' => $found[0], 'month' => $found[1], 'day' => $found[2], 'rest' => substr($text, strlen($match[0]))];
    }

    /** @param array{year: ?int, month: ?int, day: ?int} $point without a year it is the latest one that has begun */
    private function periodOf(array $point): ?Period
    {
        ['year' => $year, 'month' => $month, 'day' => $day] = $point;

        if ($month === null) {
            return Period::between("{$year}-01-01", "{$year}-12-31");
        }

        $date = fn (int $year) => sprintf('%d-%02d-%02d', $year, $month, $day ?? 1);

        if ($year === null) {
            $today = Period::today();
            $year = $date($today->year) > $today->toDateString() ? $today->year - 1 : $today->year;
        }

        if (! checkdate($month, $day ?? 1, $year)) {
            return null;
        }

        return $day === null ? Period::month(sprintf('%d-%02d', $year, $month)) : Period::between($date($year), $date($year));
    }

    private function wordsIn(string $text): int
    {
        return count(preg_split('/ /', $text, flags: PREG_SPLIT_NO_EMPTY));
    }
}
