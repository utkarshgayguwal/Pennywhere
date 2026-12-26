<?php

namespace Tests\Support;

use App\Enums\CategorySource;
use App\Enums\Direction;
use App\Enums\EntrySource;
use App\Enums\MerchantKind;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Merchant;
use App\Models\StatementImport;
use App\Services\Ledger\LedgerService;
use Brick\Math\BigDecimal;
use Illuminate\Support\Str;

/** Puts payments straight into the ledger, without a statement. */
trait MakesPayments
{
    /** @param list<string> $dates */
    protected function pay(BankAccount $account, string $shop, string $category, string $amount, array $dates): Merchant
    {
        $user = $account->user;
        $merchant = Merchant::firstOrCreate(['user_id' => $user->id, 'name' => $shop], ['kind' => MerchantKind::Shop]);
        $import = StatementImport::firstWhere('bank_account_id', $account->id)
            ?? StatementImport::forceCreate(['user_id' => $user->id, 'bank_account_id' => $account->id, 'file_hash' => Str::random(64), 'status' => 'confirmed']);
        $to = $user->ledgerAccounts()->where('name', $category)->sole();

        foreach ($dates as $date) {
            $entry = app(LedgerService::class)->move($user, $date, $shop, EntrySource::Import, $to, $account->ledgerAccount, BigDecimal::of($amount));
            BankTransaction::forceCreate([
                'user_id' => $user->id, 'bank_account_id' => $account->id, 'statement_import_id' => $import->id, 'transaction_date' => $date,
                'narration' => $shop, 'direction' => Direction::Out, 'amount' => $amount, 'balance_after' => '0.00', 'row_hash' => Str::random(64),
                'source_page' => 1, 'merchant_id' => $merchant->id, 'ledger_account_id' => $to->id,
                'category_source' => CategorySource::User, 'journal_entry_id' => $entry->id,
            ]);
        }

        return $merchant;
    }
}
