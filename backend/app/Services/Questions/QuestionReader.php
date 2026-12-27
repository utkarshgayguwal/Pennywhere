<?php

namespace App\Services\Questions;

use App\Enums\CategoryKind;
use App\Enums\Direction;
use App\Models\User;
use App\Services\Reports\Period;

/**
 * Turns a question into filters with fixed patterns, without AI. Every word has to be understood: "food except Swiggy"
 * must not be answered as "food".
 */
class QuestionReader
{
    /** Words that change nothing about the answer. */
    private const array FILLERS = [
        NameFinder::TAKEN, 'how', 'much', 'did', 'do', 'does', 'have', 'has', 'i', 'my', 'me', 'the', 'a', 'an', 'on', 'in', 'at', 'to', 'for', 'from', 'of', 'and',
        'was', 'is', 'were', 'are', 'what', 'whats', 'total', 'money', 'amount', 'give', 'gave', 'given', 'send', 'sent', 'transfer', 'transferred',
        'pay', 'paid', 'payment', 'payments', 'cost', 'rs', 'rupees', 'please', 'go', 'went', 'it',
    ];

    private const array SPENDING = ['spend', 'spent', 'spending', 'spendings', 'expense', 'expenses', 'expenditure'];

    private const array PAYING = ['pay', 'paid', 'cost'];

    private const array EARNING = ['earn', 'earned', 'earning', 'earnings', 'income', 'receive', 'received', 'get', 'got'];

    private const array INVESTING = ['invest', 'invested', 'investing', 'investment', 'investments'];

    private const array COMPARING = ['compare', 'compared', 'comparison', 'vs', 'versus', 'difference'];

    /** Words that need one of those: "food with Rahul" is no comparison. */
    private const array JOINING = ['with', 'than', 'between'];

    private const array LARGEST = ['top', 'biggest', 'largest', 'highest', 'most', 'where'];

    private const array LISTS = [
        'category' => TopOf::Categories, 'categories' => TopOf::Categories, 'shop' => TopOf::Payees, 'shops' => TopOf::Payees,
        'merchant' => TopOf::Payees, 'merchants' => TopOf::Payees, 'people' => TopOf::Payees, 'person' => TopOf::Payees, 'persons' => TopOf::Payees,
    ];

    private const array NUMBERS = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10];

    private const int USUAL_COUNT = 5;

    private const int MOST = 20;

    public function __construct(private readonly NameFinder $names, private readonly PeriodReader $periods) {}

    /** @throws NotUnderstood */
    public function read(User $user, string $text): Question
    {
        $words = Words::of($text);

        // "Show me" is no sign that someone paid "me".
        if (in_array($words[0] ?? '', ['show', 'tell', 'give'], true) && ($words[1] ?? '') === 'me') {
            $words = array_slice($words, 2);
        }

        [$found, $rest] = $this->names->find($user, $words, $this->isReserved(...));
        [$periods, $left] = $this->periodsIn($rest);
        $subjects = array_map(fn (array $same) => count($same) === 1 ? $same[0] : throw $this->severalNamed($text, $same), $found);
        $isTop = array_intersect($left, self::LARGEST) !== [];
        $isComparing = array_intersect($left, self::COMPARING) !== [];
        $unknown = array_values(array_filter($left, fn (string $word) => ! $this->isOwnWord($word, $isTop, $isComparing)));

        if ($unknown !== []) {
            $subjects[] = $this->nameWith($user, $text, $unknown, $periods);
        }

        return $isTop
            ? $this->top($subjects, $periods, $left)
            : $this->amounts($subjects, $periods, $left);
    }

    /**
     * @param  list<Subject>  $subjects
     * @param  list<Period>  $periods
     * @param  list<string>  $left
     */
    private function top(array $subjects, array $periods, array $left): Question
    {
        $lists = array_values(array_unique(array_intersect_key(self::LISTS, array_flip($left)), SORT_REGULAR));
        $counts = array_values(array_filter(array_map($this->number(...), $left)));

        if ($subjects !== []) {
            throw new NotUnderstood('A list of the largest is always about all your spending, not about one category or shop.');
        }

        if (array_intersect($left, [...self::EARNING, ...self::INVESTING]) !== []) {
            throw new NotUnderstood('A list of the largest is about spending only.');
        }

        // "Where did my money go" asks for categories without saying so.
        if ($lists === [] && in_array('where', $left, true)) {
            $lists = [TopOf::Categories];
        }

        if (count($lists) !== 1) {
            throw new NotUnderstood('Say what to list: categories, or shops and people.');
        }

        if (count($periods) > 1 || count($counts) > 1) {
            throw new NotUnderstood('A list of the largest is about one period.');
        }

        if (($counts[0] ?? 1) > self::MOST) {
            throw new NotUnderstood('A list has at most '.self::MOST.' lines.');
        }

        return new Question([], $periods ?: [null], $lists[0], $counts[0] ?? self::USUAL_COUNT);
    }

    /**
     * @param  list<Subject>  $subjects
     * @param  list<Period>  $periods
     * @param  list<string>  $left
     */
    private function amounts(array $subjects, array $periods, array $left): Question
    {
        $says = fn (array $words) => array_intersect($left, $words) !== [];
        $kinds = array_keys(array_filter([
            CategoryKind::Expense->value => $says(self::SPENDING),
            CategoryKind::Income->value => $says(self::EARNING),
            CategoryKind::Investment->value => $says(self::INVESTING),
        ]));

        if ($subjects === []) {
            $kinds = $kinds === [] && $says(self::PAYING) ? [CategoryKind::Expense->value] : $kinds;
            $subjects = array_map(fn (string $kind) => Subject::everything(CategoryKind::from($kind)), $kinds);
        } else {
            $earning = in_array(CategoryKind::Income->value, $kinds, true);
            $spending = in_array(CategoryKind::Expense->value, $kinds, true);
            $isIncoming = $earning || in_array('me', $left, true) || (in_array('from', $left, true) && ! $spending && ! $says(self::PAYING));
            $subjects = array_map(fn (Subject $subject) => $this->checked($subject, $earning, $spending, $isIncoming), $subjects);
        }

        if ($subjects === []) {
            throw new NotUnderstood('Say what to add up: a category, a shop, a person or a tag, or whether you mean spent, earned or invested.');
        }

        $lines = count($subjects) * max(1, count($periods));

        if ($lines > 2) {
            throw new NotUnderstood('Only two amounts can be put side by side. Ask about fewer names or periods.');
        }

        // "Food at Swiggy" means only what is both, which is not the same as two amounts.
        if (count($subjects) === 2 && ! $says([...self::COMPARING, 'and'])) {
            throw new NotUnderstood('Ask about one name at a time, or put “and” between two to see both.');
        }

        if ($lines === 1 && $says(self::COMPARING)) {
            throw new NotUnderstood('To compare, name two periods, such as “this month and last month”, or two categories or shops.');
        }

        return new Question($subjects, $periods ?: [null]);
    }

    /** "How much did I earn from food" has no answer, because Food holds spending. */
    private function checked(Subject $subject, bool $earning, bool $spending, bool $isIncoming): Subject
    {
        if ($subject->isMerchant()) {
            return Subject::merchant($subject->value, $subject->name, $isIncoming ? Direction::In : Direction::Out);
        }

        $isIncome = $subject->kind === CategoryKind::Income;

        return match (true) {
            $earning && ! $isIncome => throw new NotUnderstood("“{$subject->name}” is about money you spend or invest, not money you earn."),
            $spending && $isIncome => throw new NotUnderstood("“{$subject->name}” is about money you earn, not money you spend."),
            default => $subject,
        };
    }

    /**
     * @param  list<string>  $words
     * @return array{list<Period>, list<string>}
     */
    private function periodsIn(array $words): array
    {
        // In "compare March to April" and "difference between March and April", there are two periods.
        if (array_intersect($words, ['compare', 'difference']) !== []) {
            $apart = $this->periods->read($words, withRanges: false);

            if (count($apart[0]) === 2) {
                return $apart;
            }
        }

        return $this->periods->read($words, withRanges: true);
    }

    /**
     * @param  list<string>  $unknown
     * @param  list<Period>  $periods
     */
    private function nameWith(User $user, string $text, array $unknown, array $periods): Subject
    {
        $phrase = implode(' ', $unknown);
        $subjects = $this->names->containing($user, $unknown);

        if ($subjects->count() === 1) {
            return $subjects[0];
        }

        if ($subjects->count() > 1) {
            throw new NotUnderstood("More than one name has “{$phrase}” in it.", $this->suggestions($text, $phrase, $subjects->all()));
        }

        throw new NotUnderstood(
            count($unknown) === 1 ? "I don’t know the word “{$phrase}”." : "I don’t know the words “{$phrase}”.",
            filters: ['search' => $phrase, ...(count($periods) === 1 ? array_combine(['from', 'to'], $periods[0]->dates()) : [])],
        );
    }

    /** @param list<Subject> $subjects */
    private function severalNamed(string $text, array $subjects): NotUnderstood
    {
        if ($subjects[0]->isMerchant()) {
            return new NotUnderstood("There is more than one “{$subjects[0]->name}”. You can put them together on the screen “Shops and people”.");
        }

        $name = last(explode(' > ', $subjects[0]->name));

        return new NotUnderstood("More than one category is called “{$name}”.", $this->suggestions($text, $name, $subjects));
    }

    /**
     * @param  list<Subject>  $subjects
     * @return list<string> the question with each name written in full
     */
    private function suggestions(string $text, string $phrase, array $subjects): array
    {
        $questions = array_map(fn (Subject $subject) => preg_replace_callback(
            '/'.preg_quote($phrase, '/').'/iu', fn () => $subject->name, $text, 1, $replaced,
        ), array_slice($subjects, 0, self::USUAL_COUNT));

        return array_values(array_unique(array_filter($questions, fn (string $question) => $question !== $text)));
    }

    private function isOwnWord(string $word, bool $isTop, bool $isComparing): bool
    {
        return in_array($word, [...self::FILLERS, ...self::SPENDING, ...self::EARNING, ...self::INVESTING, ...self::COMPARING, ...self::LARGEST], true)
            || isset(self::LISTS[$word])
            || ($isTop && $this->number($word) !== null)
            || ($isComparing && in_array($word, self::JOINING, true));
    }

    private function isReserved(string $word): bool
    {
        return $this->isOwnWord($word, isTop: true, isComparing: true) || PeriodReader::isPeriodWord($word);
    }

    private function number(string $word): ?int
    {
        return self::NUMBERS[$word] ?? (preg_match('/^[1-9]\d{0,2}$/', $word) ? (int) $word : null);
    }
}
