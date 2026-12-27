<?php

namespace App\Services\Questions;

use App\Enums\CategoryKind;
use App\Enums\Direction;

/** What a question is about: a category, a tag, a shop or person, or everything of one kind. */
final readonly class Subject
{
    /** @param string $filter the filter of the transactions screen that finds its payments */
    private function __construct(
        public string $filter,
        public int|string $value,
        public ?string $name,
        public ?CategoryKind $kind = null,
        public bool $isTopLevel = true,
        public Direction $direction = Direction::Out,
    ) {}

    public static function category(int $id, string $name, CategoryKind $kind, bool $isTopLevel): self
    {
        return new self('category_id', $id, $name, $kind, $isTopLevel);
    }

    public static function tag(int $id, string $name): self
    {
        return new self('tag_id', $id, $name, CategoryKind::Expense);
    }

    public static function merchant(int $id, string $name, Direction $direction = Direction::Out): self
    {
        return new self('merchant_id', $id, $name, direction: $direction);
    }

    public static function everything(CategoryKind $kind): self
    {
        return new self('kind', $kind->value, null, $kind);
    }

    public function isMerchant(): bool
    {
        return $this->filter === 'merchant_id';
    }

    /** @return array<string, string> */
    public function filters(): array
    {
        // A tag adds up spending only, as on the tags screen.
        return [$this->filter => (string) $this->value, ...($this->filter === 'tag_id' ? ['kind' => CategoryKind::Expense->value] : [])];
    }
}
