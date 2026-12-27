<?php

namespace App\Services\Merchants;

use App\Enums\Direction;
use App\Enums\MerchantKind;
use App\Models\BankTransaction;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\RecurringItem;
use App\Models\User;
use App\Services\Imports\PreviewCategorizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MerchantService
{
    public function __construct(private readonly PreviewCategorizer $previews) {}

    /** @return LengthAwarePaginator<int, Merchant> */
    public function listFor(User $user, ?string $search): LengthAwarePaginator
    {
        $like = '%'.addcslashes($search ?? '', '%_\\').'%';

        return $user->merchants()
            ->with('defaultCategory', 'aliases')
            ->withCount('transactions')
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', $like)
                ->orWhereHas('aliases', fn (Builder $query) => $query->whereLike('pattern', $like))))
            ->orderByDesc('transactions_count')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50);
    }

    /** @param array{name?: string, kind?: string, category_id?: ?int} $data */
    public function update(Merchant $merchant, array $data): Merchant
    {
        DB::transaction(function () use ($merchant, $data): void {
            if (array_key_exists('category_id', $data)) {
                $merchant->default_ledger_account_id = $data['category_id'];
            }

            $merchant->fill(Arr::only($data, ['name', 'kind']))->save();
            $this->previews->refresh($merchant->user_id);
        });

        return $this->withDetails($merchant);
    }

    /**
     * Remembers the category the user chose for a payment. A payment to a shop is enough. For anyone else
     * the user has to ask for it, because one friend can receive rent and a dinner share. So too when the shop was paid
     * for a friend, because the next bill there is the user's own.
     */
    public function learn(BankTransaction $transaction, int $categoryId, bool $remember): void
    {
        $merchant = $transaction->merchant;
        $isShopPayment = $merchant?->kind === MerchantKind::Shop && $transaction->direction === Direction::Out;

        $isForPerson = LedgerAccount::whereKey($categoryId)->people()->exists();

        if ($merchant !== null && ($remember || ($isShopPayment && ! $isForPerson))) {
            $merchant->update(['default_ledger_account_id' => $categoryId]);
            $this->previews->refresh($merchant->user_id);
        }
    }

    /** Makes two entries for the same shop or person one. The one that stays keeps its name and category. */
    public function merge(Merchant $merchant, Merchant $into): Merchant
    {
        DB::transaction(function () use ($merchant, $into): void {
            $merchant->aliases()->update(['merchant_id' => $into->id]);
            $merchant->transactions()->update(['merchant_id' => $into->id]);
            RecurringItem::where('merchant_id', $merchant->id)->update(['merchant_id' => $into->id]);

            if ($into->default_ledger_account_id === null) {
                $into->update(['default_ledger_account_id' => $merchant->default_ledger_account_id]);
            }

            $merchant->delete();
            $this->previews->refresh($into->user_id);
        });

        return $this->withDetails($into);
    }

    private function withDetails(Merchant $merchant): Merchant
    {
        return $merchant->load('defaultCategory', 'aliases')->loadCount('transactions');
    }
}
