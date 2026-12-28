<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\Reports\Period;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Throwable;

/**
 * A question an AI app may ask. What it answers leaves the app, so an answer holds totals, and the names the user
 * gave to categories, goals, loans and tags. Never a single payment, a shop, a person, an account number or a UPI ID. The app adds up every amount, so that the AI doesn't.
 */
abstract class MoneyTool extends Tool
{
    /**
     * Tells the AI app that asking changes nothing. The package's attributes would have to be repeated on every tool.
     *
     * @return array<string, bool>
     */
    public function annotations(): array
    {
        return ['readOnlyHint' => true, 'openWorldHint' => false];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        // Read again each time, because a local server keeps running after a user is suspended.
        $user = $request->user()?->fresh();

        if (! $user instanceof User || ! $user->isActive()) {
            return Response::error('Nobody is signed in to Pennywhere here.');
        }

        try {
            return Response::structured([
                ...$this->answer($user, $request->validate($this->rules())),
                'currency' => 'INR',
                'today' => Period::today()->toDateString(),
                'newest_bank_payment' => $this->newestBankPayment($user),
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            // The package would pass the message on to the AI in debug mode, and it can hold a user's data.
            report($exception);

            return Response::error('Pennywhere could not work this out.');
        }
    }

    /** @return array<string, mixed> */
    abstract protected function rules(): array;

    /**
     * @param  array<string, string>  $input
     * @return array<string, mixed>
     */
    abstract protected function answer(User $user, array $input): array;

    /** @return array<string, list<string>> */
    protected function periodRules(string $from = 'from', string $to = 'to'): array
    {
        return [
            $from => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            $to => ['required', 'date_format:Y-m-d', "after_or_equal:{$from}", 'before_or_equal:2099-12-31'],
        ];
    }

    /** A total of 0 after this day can simply mean that the statement is not imported yet. */
    private function newestBankPayment(User $user): ?string
    {
        $date = $user->bankTransactions()->whereNotNull('journal_entry_id')->max('transaction_date');

        return $date === null ? null : substr($date, 0, 10);
    }
}
