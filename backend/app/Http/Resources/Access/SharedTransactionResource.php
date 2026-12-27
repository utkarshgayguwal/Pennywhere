<?php

namespace App\Http\Resources\Access;

use App\Enums\AccountSubtype;
use App\Enums\MerchantKind;
use App\Models\BankTransaction;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One payment, as an admin sees it. Never add the bank's text, the user's own words, tags, account names or a person's
 * name: they can hold UPI IDs, phone numbers and account numbers.
 *
 * @property-read BankTransaction|JournalEntry $resource
 */
class SharedTransactionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $item = $this->resource;
        $isRow = $item instanceof BankTransaction;
        $parts = $isRow ? $item->parts() : collect([$item->categoryLine()]);

        return [
            // Both kinds count from 1.
            'id' => ($isRow ? 'row-' : 'entry-').$item->id,
            'date' => ($isRow ? $item->transaction_date : $item->entry_date)->toDateString(),
            'direction' => $isRow ? $item->direction : $item->direction(),
            'amount' => $isRow ? $item->amount : $item->amount(),
            'payee' => $isRow ? $this->payee($item->merchant) : null,
            'by_hand' => ! $isRow,
            'parts' => $parts->map(fn (JournalLine $part) => ['category' => $this->category($part->ledgerAccount), 'amount' => $part->amount()])->all(),
        ];
    }

    /** A shop whose name holds a UPI ID or a long number is only called a shop. */
    private function payee(?Merchant $merchant): ?string
    {
        return match (true) {
            $merchant === null => null,
            $merchant->kind === MerchantKind::Person => 'Person',
            preg_match('/@|\d{4}/', $merchant->name) === 1 => 'Shop',
            default => $merchant->name,
        };
    }

    private function category(LedgerAccount $account): string
    {
        return match ($account->subtype) {
            AccountSubtype::Bank => 'Transfer between own accounts',
            // Not who it was.
            AccountSubtype::Person => 'Lent or borrowed',
            default => $account->name,
        };
    }
}
