<?php

namespace App\Services\Questions;

use Exception;

/** Says in plain words why a question has no answer. The app never guesses. */
class NotUnderstood extends Exception
{
    /**
     * @param  list<string>  $suggestions  the same question with a name that is known
     * @param  array<string, string>  $filters  what the list of transactions can be searched for instead
     */
    public function __construct(string $reason, public readonly array $suggestions = [], public readonly array $filters = [])
    {
        parent::__construct($reason);
    }
}
