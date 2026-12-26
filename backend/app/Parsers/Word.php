<?php

namespace App\Parsers;

/**
 * One word of a PDF and where it sits on its page, in points from the top left.
 */
final readonly class Word
{
    public function __construct(
        public int $page,
        public float $left,
        public float $top,
        public float $right,
        public float $bottom,
        public string $text,
    ) {}

    public function centre(): float
    {
        return ($this->left + $this->right) / 2;
    }
}
