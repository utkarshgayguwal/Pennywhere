<?php

namespace Tests\Feature\Ledger;

use App\Enums\EntrySource;
use App\Models\LedgerAccount;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    private function move(User $user, LedgerAccount $to, LedgerAccount $from, string $amount): void
    {
        app(LedgerService::class)->move($user, '2026-04-01', 'Sample', EntrySource::Import, $to, $from, BigDecimal::of($amount));
    }

    public function test_money_is_debited_where_it_went_and_credited_where_it_left(): void
    {
        $user = User::factory()->create();
        [$food, $bank] = LedgerAccount::factory(2)->for($user)->create();

        $this->move($user, $food, $bank, '450.10');

        $lines = $user->journalEntries()->sole()->lines;
        $this->assertSame(['450.10', '0.00'], [$lines[0]->debit, $lines[0]->credit]);
        $this->assertSame(['0.00', '450.10'], [$lines[1]->debit, $lines[1]->credit]);
        $this->assertSame([$food->id, $bank->id], $lines->pluck('ledger_account_id')->all());
    }

    #[TestWith(['0'])]
    #[TestWith(['-5'])]
    #[TestWith(['1.005'])]
    public function test_a_wrong_amount_is_refused(string $amount): void
    {
        $user = User::factory()->create();
        [$to, $from] = LedgerAccount::factory(2)->for($user)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->move($user, $to, $from, $amount);
    }

    public function test_another_users_account_is_refused(): void
    {
        $mine = LedgerAccount::factory()->create();
        $theirs = LedgerAccount::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->move($mine->user, $theirs, $mine, '10');
    }
}
