<?php

namespace App\Services\Questions;

use App\Enums\CategoryKind;
use App\Enums\Direction;
use App\Models\BankTransaction;
use App\Models\User;
use App\Services\Reports\LedgerTotals;
use App\Services\Reports\Period;
use App\Services\Transactions\TransactionService;
use Brick\Math\BigDecimal;

/**
 * Answers a question from the ledger. Each amount comes with the filters that show its payments.
 */
class QuestionService
{
    public function __construct(
        private readonly QuestionReader $reader,
        private readonly LedgerTotals $totals,
        private readonly TransactionService $transactions,
    ) {}

    /** @return array<string, mixed> */
    public function answer(User $user, string $text): array
    {
        try {
            $question = $this->reader->read($user, $text);
        } catch (NotUnderstood $problem) {
            return ['is_understood' => false, 'reason' => $problem->getMessage(), 'suggestions' => $problem->suggestions, 'filters' => (object) $problem->filters];
        }

        return [
            'is_understood' => true,
            ...$question->topOf === null ? $this->amounts($user, $question) : $this->top($user, $question),
            'records_until' => $this->recordsUntil($user, $question->periods),
        ];
    }

    /** @return array<string, mixed> */
    private function amounts(User $user, Question $question): array
    {
        $lines = [];

        foreach ($question->subjects as $subject) {
            foreach ($question->periods as $period) {
                $lines[] = $this->line($user, $subject, $period);
            }
        }

        return [
            'shape' => count($lines) === 1 ? 'amount' : 'compare',
            'lines' => $lines,
            // Above zero when the first is more. Spent and earned have no useful difference here.
            'difference' => count($lines) === 2 && $lines[0]['verb'] === $lines[1]['verb']
                ? (string) BigDecimal::of($lines[0]['amount'])->minus($lines[1]['amount'])
                : null,
            'filters' => $lines[0]['filters'],
        ];
    }

    /** @return array<string, mixed> */
    private function line(User $user, Subject $subject, ?Period $period): array
    {
        $filters = [...$subject->filters(), ...$this->dates($period)];
        $range = $period ?? Period::always();
        $moved = $this->transactions->totalsFor($user, $filters);
        $isOut = $subject->isMerchant() ? $subject->direction === Direction::Out : $subject->kind !== CategoryKind::Income;
        $amount = match ($subject->filter) {
            'category_id' => $this->totals->forCategory($user, $range, $subject->kind, $subject->value),
            'tag_id' => $this->totals->forTag($user, $range, $subject->value),
            'kind' => $this->totals->total($user, $range, $subject->kind),
            'merchant_id' => $moved[$isOut ? 'money_out' : 'money_in'],
        };

        return [
            'name' => $subject->name,
            // What the money did: a shop has no kind, because one shop can be in several categories.
            'verb' => $subject->isMerchant() ? ($isOut ? 'paid' : 'received') : match ($subject->kind) {
                CategoryKind::Expense => 'spent',
                CategoryKind::Income => 'earned',
                CategoryKind::Investment => 'invested',
            },
            'amount' => (string) $amount,
            'money_in' => $moved['money_in'],
            'money_out' => $moved['money_out'],
            'is_net' => ! $subject->isMerchant(),
            ...$this->span($period),
            'filters' => $filters,
        ];
    }

    /** @return array<string, mixed> */
    private function top(User $user, Question $question): array
    {
        $period = $question->periods[0];
        $range = $period ?? Period::always();
        $isCategories = $question->topOf === TopOf::Categories;
        $amounts = match ($question->topOf) {
            TopOf::Categories => $this->totals->byTopCategory($user, $range),
            TopOf::Payees => $this->totals->byMerchant($user, $range),
        };
        $names = ($isCategories ? $user->ledgerAccounts() : $user->merchants())->whereKey(array_keys($amounts))->pluck('name', 'id');
        $items = collect($amounts)
            ->filter(fn (BigDecimal $amount) => $amount->isPositive())
            ->map(fn (BigDecimal $amount, int $id) => ['id' => $id, 'name' => $names[$id], 'amount' => $amount])
            ->sort(fn (array $a, array $b) => $b['amount']->compareTo($a['amount']) ?: $a['name'] <=> $b['name'])
            ->take($question->count)
            ->map(fn (array $item) => [
                'name' => $item['name'],
                'amount' => (string) $item['amount'],
                'filters' => [$isCategories ? 'category_id' : 'merchant_id' => (string) $item['id'], 'kind' => CategoryKind::Expense->value, ...$this->dates($period)],
            ])
            ->values()
            ->all();

        return [
            'shape' => 'top',
            'top_of' => $question->topOf->value,
            'items' => $items,
            'spent' => (string) $this->totals->total($user, $range, CategoryKind::Expense),
            ...$this->span($period),
            'filters' => ['kind' => CategoryKind::Expense->value, ...$this->dates($period)],
        ];
    }

    /** @return array{from: ?string, to: ?string, is_running: bool} */
    private function span(?Period $period): array
    {
        [$from, $to] = $period?->dates() ?? [null, null];

        return ['from' => $from, 'to' => $to, 'is_running' => $period?->daysLeft() !== null && $period->to > Period::today()];
    }

    /** @return array<string, string> */
    private function dates(?Period $period): array
    {
        return $period === null ? [] : array_combine(['from', 'to'], $period->dates());
    }

    /**
     * The last day the statements cover, when the question reaches past it. An answer of ₹0 for last month may only mean
     * that its statement is missing.
     *
     * @param  list<Period|null>  $periods
     */
    private function recordsUntil(User $user, array $periods): ?string
    {
        $newest = BankTransaction::where('user_id', $user->id)->whereNotNull('journal_entry_id')->max('transaction_date');
        $today = Period::today()->toDateString();
        $asked = max(array_map(fn (?Period $period) => min($period?->dates()[1] ?? $today, $today), $periods));

        return $newest !== null && $newest < $asked ? substr($newest, 0, 10) : null;
    }
}
