<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Forecast\ForecastService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('What all bank accounts together will probably hold at the end of the coming months. It is a guess from the last full months, recurring payments and what the user has planned, so say that. "runs_out" is the first month that would end below zero. "problem" says why there is no forecast: no_records, old_records or too_short.')]
class ForecastTotals extends MoneyTool
{
    public function __construct(private readonly ForecastService $forecast) {}

    public function schema(JsonSchema $schema): array
    {
        return ['months' => $schema->integer()->enum([3, 6, 12])->description('How many months after this one.')->required()];
    }

    protected function rules(): array
    {
        return ['months' => ['required', 'integer', 'in:3,6,12']];
    }

    protected function answer(User $user, array $input): array
    {
        $forecast = $this->forecast->show($user, (int) $input['months']);

        return [
            'problem' => $forecast['problem'],
            'in_banks_now' => $forecast['now'],
            'usual' => $forecast['usual'],
            // What is planned is in these amounts already. Its names stay here.
            'months' => array_map(fn (array $month) => Arr::only($month, ['month', 'in', 'recurring', 'other', 'end']), $forecast['months']),
            'runs_out' => $forecast['runs_out'],
        ];
    }
}
