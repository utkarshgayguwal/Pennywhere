<?php

namespace App\Services\Merchants;

use App\Models\Merchant;
use App\Models\MerchantAlias;
use App\Parsers\Payee;
use Illuminate\Support\Str;

class MerchantResolver
{
    /** Finds the user's merchant for a payee, or adds one. */
    public function resolve(int $userId, Payee $payee): Merchant
    {
        $pattern = Str::limit($payee->key, 255, '');
        $alias = MerchantAlias::with('merchant.defaultCategory')
            ->where('user_id', $userId)
            ->where('match_type', MerchantAlias::PAYEE)
            ->where('pattern', $pattern)
            ->first();

        if ($alias !== null) {
            return $alias->merchant;
        }

        $merchant = Merchant::create([
            'user_id' => $userId,
            'name' => Str::limit($payee->name, 255, ''),
            'kind' => $payee->kind,
            'default_ledger_account_id' => null,
        ]);
        $merchant->aliases()->create(['user_id' => $userId, 'match_type' => MerchantAlias::PAYEE, 'pattern' => $pattern]);

        return $merchant->load('defaultCategory');
    }
}
