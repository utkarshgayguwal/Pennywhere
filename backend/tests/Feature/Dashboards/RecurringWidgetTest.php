<?php

namespace Tests\Feature\Dashboards;

use App\Enums\EntrySource;
use App\Enums\RecurringStatus;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use App\Services\Recurring\RecurringService;
use Brick\Math\BigDecimal;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class RecurringWidgetTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private const string JUNE = 'from=2026-06-01&to=2026-06-30';

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 12:00:00');
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
        $this->actingAs($this->user);

        // Paid on the 5th and still due on the 20th. The statement reaches 10 June.
        $this->pay($this->account, 'Funds', 'Mutual funds', '5000.00', ['2026-04-05', '2026-05-05', '2026-06-05']);
        $this->pay($this->account, 'Films', 'Subscriptions', '200.00', ['2026-04-20', '2026-05-20']);
        $this->pay($this->account, 'Bank', 'Loans', '3000.00', ['2026-04-02', '2026-05-02', '2026-06-02']);
        $this->pay($this->account, 'Cafe', 'Eating out', '700.00', ['2026-06-10']);
        app(RecurringService::class)->refresh($this->user);
        RecurringItem::query()->update(['status' => RecurringStatus::Active]);

        $accounts = $this->user->ledgerAccounts();
        app(LedgerService::class)->move(
            $this->user, '2026-06-01', 'Salary', EntrySource::Import, $this->account->ledgerAccount,
            $accounts->where('name', 'Salary')->sole(), BigDecimal::of('20000.00'),
        );
    }

    public function test_free_to_spend_takes_off_what_was_paid_and_what_is_still_due(): void
    {
        $this->getJson('/api/dashboard/widgets/free_to_spend?'.self::JUNE)->assertOk()->assertJsonPath('data', [
            'amount' => '11100.00',
            'earned' => '20000.00',
            'spent' => '700.00',
            'invested' => '5000.00',
            'loans' => '3000.00',
            'lent' => '0.00',
            'still_due' => '200.00',
        ]);
    }

    public function test_nothing_is_due_in_a_month_the_statements_have_passed(): void
    {
        BankTransaction::where('narration', 'Films')->where('transaction_date', '2026-05-20')->update(['transaction_date' => '2026-04-21']);

        $this->getJson('/api/dashboard/widgets/free_to_spend?from=2026-05-01&to=2026-05-31')->assertJsonPath('data.still_due', '0.00');
    }

    public function test_fixed_outflow_shows_the_monthly_total_and_what_is_next(): void
    {
        $this->getJson('/api/dashboard/widgets/fixed_outflow?from=2026-01-01&to=2026-01-31')->assertOk()->assertJson(['data' => [
            'monthly_total' => '8200.00',
            'count' => 3,
            'suggestions' => 0,
            'next' => [
                ['name' => 'Films', 'date' => '2026-06-20', 'amount' => '200.00'],
                ['name' => 'Bank', 'date' => '2026-07-02', 'amount' => '3000.00'],
                ['name' => 'Funds', 'date' => '2026-07-05', 'amount' => '5000.00'],
            ],
        ]]);
    }

    public function test_the_money_story_compares_with_the_same_days_before(): void
    {
        $this->pay($this->account, 'Cafe', 'Groceries', '100.00', ['2026-05-10', '2026-05-11']);
        $this->pay($this->account, 'Bus', 'Travel', '900.00', ['2026-05-12']);

        $this->getJson('/api/dashboard/widgets/money_story?'.self::JUNE)->assertOk()->assertJson(['data' => [
            'spent' => '700.00',
            'earned' => '20000.00',
            'kept' => '19300.00',
            'comparison' => [
                'from' => '2026-05-01',
                'to' => '2026-05-15',
                'change' => '-400.00',
                'grew' => ['name' => 'Food', 'amount' => '700.00', 'change' => '500.00'],
                'fell' => ['name' => 'Travel', 'amount' => '0.00', 'change' => '900.00'],
            ],
            'largest_payment' => ['name' => 'Cafe', 'date' => '2026-06-10', 'amount' => '700.00'],
        ]]);
        $this->getJson('/api/dashboard/widgets/money_story?from=2025-01-01&to=2025-01-31')
            ->assertJsonPath('data.comparison', null)
            ->assertJsonPath('data.largest_payment', null);
    }
}
