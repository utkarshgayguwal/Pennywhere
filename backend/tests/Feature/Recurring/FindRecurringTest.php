<?php

namespace Tests\Feature\Recurring;

use App\Enums\Frequency;
use App\Enums\RecurringKind;
use App\Enums\RecurringStatus;
use App\Models\BankAccount;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Recurring\RecurringService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ImportsStatements;
use Tests\Support\MakesPayments;
use Tests\TestCase;

class FindRecurringTest extends TestCase
{
    use ImportsStatements, MakesPayments;

    private User $user;

    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->registeredUser();
        $this->account = $this->sbiAccount($this->user);
    }

    private function refresh(): void
    {
        app(RecurringService::class)->refresh($this->user);
    }

    /** @return array<string, array{string, list<string>, ?Frequency}> category, dates, what is found */
    public static function payments(): array
    {
        return [
            'a SIP, moved by weekends' => ['Mutual funds', ['2026-04-05', '2026-05-07', '2026-06-05'], Frequency::Monthly],
            'a subscription seen twice' => ['Subscriptions', ['2026-04-30', '2026-05-30'], Frequency::Monthly],
            'a recharge for 28 days' => ['Mobile recharge', ['2026-04-01', '2026-04-29'], Frequency::Every28Days],
            'a recharge for 84 days' => ['Mobile recharge', ['2026-01-01', '2026-03-26'], Frequency::Every84Days],
            'a yearly insurance' => ['Insurance', ['2025-04-10', '2026-04-12'], Frequency::Yearly],
            'a friend paid twice' => ['Family and gifts', ['2026-04-01', '2026-05-01'], null],
            'a friend paid every month' => ['Family and gifts', ['2026-04-01', '2026-05-01', '2026-06-01'], Frequency::Monthly],
            'lunch on many days' => ['Eating out', ['2026-04-01', '2026-04-02', '2026-04-09', '2026-05-01', '2026-05-20'], null],
            'one payment' => ['Subscriptions', ['2026-04-01'], null],
            'a card bill' => ['Credit cards', ['2026-04-01', '2026-05-01', '2026-06-01'], null],
        ];
    }

    /** @param list<string> $dates */
    #[DataProvider('payments')]
    public function test_what_counts_as_repeating(string $category, array $dates, ?Frequency $expected): void
    {
        $this->pay($this->account, 'Sample', $category, '500.00', $dates);
        $this->refresh();

        $this->assertSame($expected === null ? [] : [$expected], RecurringItem::pluck('frequency')->all());

        if ($expected !== null) {
            $this->assertSame(RecurringStatus::Suggested, RecurringItem::sole()->status);
            $this->assertCount(count($dates), RecurringItem::sole()->payments);
        }
    }

    public function test_a_bill_can_differ_and_two_sips_stay_apart(): void
    {
        $this->pay($this->account, 'Power', 'Electricity', '900.00', ['2026-04-08']);
        $this->pay($this->account, 'Power', 'Electricity', '1150.00', ['2026-05-09']);
        $this->pay($this->account, 'Funds', 'Mutual funds', '500.00', ['2026-04-05', '2026-05-05']);
        $this->pay($this->account, 'Funds', 'Mutual funds', '2000.00', ['2026-04-05', '2026-05-05']);
        $this->refresh();

        $this->assertSame(
            [[RecurringKind::Investment, '500.00'], [RecurringKind::Investment, '2000.00'], [RecurringKind::Bill, '1150.00']],
            RecurringItem::with('payments')->orderBy('id')->get()->map(fn (RecurringItem $item) => [$item->kind, (string) $item->amount()])->all(),
        );
    }

    public function test_a_new_payment_joins_its_item_even_after_a_missed_month_or_from_an_older_statement(): void
    {
        $this->pay($this->account, 'Films', 'Subscriptions', '199.00', ['2026-04-10', '2026-05-10']);
        $this->refresh();
        $this->pay($this->account, 'Films', 'Subscriptions', '249.00', ['2026-07-11']);
        $this->pay($this->account, 'Films', 'Subscriptions', '199.00', ['2026-03-10', '2026-06-25']);
        $this->pay($this->account, 'Films', 'Subscriptions', '999.00', ['2026-08-10']);
        $this->refresh();
        $this->refresh();

        $item = RecurringItem::with('payments')->sole();
        $this->assertSame(
            ['2026-03-10', '2026-04-10', '2026-05-10', '2026-07-11'],
            $item->payments->map(fn ($payment) => $payment->transaction_date->toDateString())->all(),
        );
        $this->assertSame('50.00', (string) $item->priceRise());
        $this->assertSame('2026-08-11', $item->dueDate()->toDateString());
    }

    public function test_a_dismissed_one_is_not_suggested_again(): void
    {
        $this->pay($this->account, 'Friend', 'Rent', '500.00', ['2026-04-01', '2026-05-01']);
        $this->refresh();
        RecurringItem::sole()->update(['status' => RecurringStatus::Dismissed]);
        $this->pay($this->account, 'Friend', 'Rent', '500.00', ['2026-06-01', '2026-07-01']);
        $this->refresh();

        $this->assertSame(RecurringStatus::Dismissed, RecurringItem::sole()->status);
    }

    public function test_confirming_a_statement_looks_for_them(): void
    {
        $import = $this->import($this->account, [
            ['05/04/2026', '05/04/2026', 'DEBIT ACHDr TEST00000000000001 SAMPLE FUNDS', '500.00', null, '9,500.00'],
            ['05/05/2026', '05/05/2026', 'DEBIT ACHDr TEST00000000000001 SAMPLE FUNDS', '500.00', null, '9,000.00'],
            ['05/06/2026', '05/06/2026', 'DEBIT ACHDr TEST00000000000001 SAMPLE FUNDS', '500.00', null, '8,500.00'],
        ]);
        $this->assertSame(0, RecurringItem::count());

        $this->postJson("/api/imports/{$import->id}/confirm")->assertOk();

        $this->assertSame('SAMPLE FUNDS', RecurringItem::with('merchant')->sole()->merchant->name);
    }
}
