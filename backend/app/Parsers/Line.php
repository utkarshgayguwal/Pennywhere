<?php

namespace App\Parsers;

/**
 * Words that sit side by side on one line, left to right.
 */
final readonly class Line
{
    /** @var non-empty-list<Word> */
    public array $words;

    /** @param non-empty-list<Word> $words */
    public function __construct(array $words)
    {
        usort($words, fn (Word $a, Word $b) => $a->left <=> $b->left);
        $this->words = $words;
    }

    public function text(): string
    {
        return implode(' ', array_column($this->words, 'text'));
    }

    public function top(): float
    {
        return $this->words[0]->top;
    }

    public function height(): float
    {
        return $this->words[0]->bottom - $this->words[0]->top;
    }

    public function left(): float
    {
        return $this->words[0]->left;
    }

    public function right(): float
    {
        return $this->words[count($this->words) - 1]->right;
    }

    public function characterWidth(): float
    {
        return ($this->right() - $this->left()) / max(1, mb_strlen($this->text()));
    }

    public function everyWordMatches(string $pattern): bool
    {
        return array_all($this->words, fn (Word $word) => preg_match($pattern, $word->text) === 1);
    }

    /** Whether any word sits at or beyond a position. */
    public function reaches(float $position): bool
    {
        return array_any($this->words, fn (Word $word) => $word->centre() >= $position);
    }
}
