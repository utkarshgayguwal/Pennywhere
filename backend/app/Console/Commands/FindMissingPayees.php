<?php

namespace App\Console\Commands;

use App\Models\BankTransaction;
use App\Parsers\ParserRegistry;
use App\Services\Merchants\MerchantResolver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For when a parser learns to recognise more payees than it did when a statement was imported.
 */
#[Signature('app:find-payees')]
#[Description('Name the shop or person of imported transactions that have none')]
class FindMissingPayees extends Command
{
    public function handle(ParserRegistry $parsers, MerchantResolver $merchants): int
    {
        $found = 0;

        foreach (BankTransaction::with('bankAccount.bank')->whereNull('merchant_id')->lazyById() as $transaction) {
            $payee = $parsers->for($transaction->bankAccount->bank)?->payee($transaction->narration);

            if ($payee !== null) {
                $transaction->update(['merchant_id' => $merchants->resolve($transaction->user_id, $payee)->id]);
                $found++;
            }
        }

        $this->components->info("Named {$found} transactions.");

        return self::SUCCESS;
    }
}
