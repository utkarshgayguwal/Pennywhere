<?php

namespace App\Services\Questions;

use App\Services\Reports\Period;

/** A question that was understood completely. */
final readonly class Question
{
    /**
     * @param  list<Subject>  $subjects
     * @param  list<Period|null>  $periods  null for all records
     * @param  TopOf|null  $topOf  set when the question asks for a list of the largest
     */
    public function __construct(public array $subjects, public array $periods, public ?TopOf $topOf = null, public int $count = 0) {}
}
