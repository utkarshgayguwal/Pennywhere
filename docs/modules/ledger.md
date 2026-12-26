# Ledger

**In one sentence:** the ledger is the record behind every number in the app, and it notes for each event both where money left and where it went.

## Transactions and ledger, what is the difference?

A **transaction** is what the bank tells you: “₹250 left on 1 April”. A **ledger entry** is what it means: “₹250 left SBI and went to Eating out”. The first has one side, the second always has two. This is called double-entry bookkeeping.

| What happened | Money went to | Money left | Spending? |
| --- | --- | --- | --- |
| Café, ₹250 | Eating out | SBI | Yes |
| Salary, ₹50,000 | SBI | Salary | No, income |
| SIP, ₹5,000 | Mutual funds | SBI | No, you still own it |
| To your other bank, ₹500 | IndusInd | SBI | No, a transfer |
| Refund, ₹250 | SBI | Eating out | It lowers spending |

Because both sides are always equal, money can't appear or vanish by mistake.

## Reading the Ledger screen

- **Debit (Dr)** is the side where money went. **Credit (Cr)** is the side it came from. They are only names for the two sides, not “good” and “bad”.
- The **trial balance** lists every account with its balance on one day. Both columns must have the same total.
- Click an account for its entries, each with the balance after it. “Balance before this period” is what it held before the first one shown.

A small trial balance after an opening balance of ₹10,000, the salary and the café:

| Account | Debit | Credit |
| --- | --- | --- |
| SBI | ₹59,750 | |
| Eating out | ₹250 | |
| Salary | | ₹50,000 |
| Opening balances | | ₹10,000 |
| **Total** | **₹60,000** | **₹60,000** |

It says: you have ₹59,750 and spent ₹250. That came from ₹50,000 of salary and the ₹10,000 you began with.

## Rules worth knowing

- An entry whose sides differ is refused by the code, so it can never be saved.
- Equal totals don't prove the category is right. A café filed under Fuel still balances.
- Balances run on from the first entry. The app doesn't start again each year.
- You can't edit anything on this screen. Correct a payment on the [Transactions](transactions.md) screen.

## Where it is in the code

| Part | File |
| --- | --- |
| The one place that writes amounts | `backend/app/Services/Ledger/LedgerService.php` |
| Trial balance and account pages | `backend/app/Services/Ledger/GeneralLedger.php` |
| Totals for dashboard and budgets | `backend/app/Services/Reports/LedgerTotals.php` |
| Screens | `frontend/src/features/ledger/` |
| Tables | `ledger_accounts`, `journal_entries` (the event), `journal_lines` (its sides) |

More detail for accountants is in [ledger and reconciliation](../ledger-and-reconciliation.md).

## Questions you may be asked

**Isn't this too much for tracking expenses?** You never have to open this screen. But without two sides, a transfer to your own bank would look like spending, a refund like income, and nothing could be checked against the bank.

**Why no decimals trouble?** Amounts are stored as exact decimals and added on the server with a decimal library. Ordinary computer numbers make 0.1 + 0.2 slightly wrong.
