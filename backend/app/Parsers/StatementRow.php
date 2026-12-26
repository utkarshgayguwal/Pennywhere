<?php

namespace App\Parsers;

use App\Enums\Direction;
use Brick\Math\BigDecimal;

/**
 * One transaction in the standard shape every bank's parser returns.
 */
final readonly class StatementRow
{
    public function __construct(
        public int $page,
        public string $date,
        public ?string $postDate,
        public string $narration,
        public ?string $reference,
        public ?string $upiNumber,
        public ?Payee $payee,
        public Direction $direction,
        public BigDecimal $amount,
        public BigDecimal $balance,
    ) {}

    /** The amount as a change to the balance: negative when money left. */
    public function change(): BigDecimal
    {
        return $this->direction === Direction::Out ? $this->amount->negated() : $this->amount;
    }
}
