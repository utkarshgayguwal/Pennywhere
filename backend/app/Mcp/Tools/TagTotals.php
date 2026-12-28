<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Tags\TagService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What was spent under each tag of the user, such as "Goa trip", in total and for each category. A payment can have several tags, so never add tags up. Refunds are taken off.')]
class TagTotals extends MoneyTool
{
    public function __construct(private readonly TagService $tags) {}

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    protected function rules(): array
    {
        return [];
    }

    protected function answer(User $user, array $input): array
    {
        return ['tags' => array_map(fn (array $tag) => [
            ...Arr::only($tag, ['name', 'spent', 'categories']),
            // Months, not days, because a tag can hold a single payment.
            'first_month' => $tag['from'] === null ? null : substr($tag['from'], 0, 7),
            'last_month' => $tag['to'] === null ? null : substr($tag['to'], 0, 7),
        ], $this->tags->listFor($user))];
    }
}
