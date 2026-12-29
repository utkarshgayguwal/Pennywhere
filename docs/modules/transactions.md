# Transactions

**In one sentence:** one searchable list of every payment, and the place where you correct what a payment was.

It holds the rows of your bank statements together with payments you added by hand.

## Finding a payment

- Search by name, UPI ID or any text from the bank. Filter by date, category, account, tag, direction and amount.
- The filters are part of the page's address, so a filtered list can be bookmarked. This is also how a number on the dashboard or a budget opens the payments behind it.
- “Save this list” keeps your filters under a name, and “Download CSV” gives the whole list as a file. See [Reports](reports.md).
- The line above the list adds up money in and out over all pages, not only the one you see.

## Correcting a payment

You can change the category of one payment, or tick several and change them together. Only the category side of the ledger entry changes. The amount, the date and the bank's text stay as printed.

If a UPI payment was refunded in the same account, the refund moves along to the new category.

## Transfers between your own accounts

*Example: you send ₹500 from SBI to IndusInd. SBI shows −₹500 and IndusInd +₹500, but you spent nothing.*

- With the same UPI number in both statements, the app pairs the two by itself.
- A payment to one of your own UPI IDs is a transfer even before the other statement is imported. Save them under [Bank accounts](bank-accounts.md).
- NEFT and IMPS share no number. Choose “Transfer with my other account…” in the category list. The app then looks for the other row: same amount, opposite direction, at most 5 days apart.
- If the other statement isn't imported yet, its row joins when it is.
- Both rows then share one ledger entry, which counts as neither spending nor income. “Not a transfer” undoes it.

## Entries added by hand

*Example: you pay ₹200 in cash for vegetables. No statement will ever show that, so you use “Add entry”.*

If someone else paid for you, choose that person at “Paid from”. See [Who owes what](people.md).

If you write down a **bank** payment and its statement comes later, the same payment would count twice. So the app asks “Is this row of your statement the same payment?” when the amount and direction are equal and the days are close: 7 days in the same account, 1 day in another.

- “Same payment” joins them, with your words and category, and the bank's date and account.
- The app always asks and never joins by itself, because two payments of ₹50 in one week are common.
- “Different payment” closes the question, and it stays closed. Only that bank row is meant: when a later statement has another row that fits, the app asks about that one. No amount changes. “Undo” is there until you leave the page.
- “Not the same payment” takes a “Same payment” back and makes them two again.

## Several entries that were one payment

*Example: you write down vegetables ₹200 and petrol ₹300. You paid for both at once, so the statement shows one row of ₹500.*

- When entries paid from the same account add up to a bank row exactly, and there is only one way to do so, the app asks “Are these entries together one row of your statement?”.
- When it isn't clear, choose “Paid together with others” on an entry. You pick the bank row and tick the entries, and the app shows how much is still missing. It saves only when they add up exactly.
- “Same payment” makes them the one row of the bank, split between their categories: ₹200 Groceries, ₹300 Fuel. Two entries of one category become one part. Tags move to the payment, and your words stay visible under it and can be searched.
- “Different payment” closes this question too, for these entries and this row together. You can still join them yourself with “Paid together with others”.
- “Not the same payment” brings your entries back as you wrote them. The bank row keeps its categories, and the money counts twice again until you join or delete them.
- The days have to be as close as for one entry: 7 days in the same account, 1 day in another.

## Splits

*Example: a ₹1,000 supermarket bill is ₹700 of groceries and ₹300 for the house.*

- Choose “Split between categories…” in the category list. You type every part but the last, which gets the rest. So the parts always add up.
- Each part counts in its own category on the dashboard and in budgets.
- A list filtered by *Groceries* shows the whole ₹1,000 payment, but its total counts ₹700, the same as the dashboard.
- A full refund over UPI is divided the same way.
- Remove parts until one is left to make it an ordinary payment again.
- A split payment, or one made of several entries, can't be marked as a transfer. Entries added by hand can't be split: add one entry per part.

## Rules worth knowing

- Nothing in a closed month can change until you reopen it, except tags, which change no amount.
- An entry that was joined with a bank row can't be edited or deleted, because it follows the bank. Its category still can change.
- “Add tag” puts your own label on a payment, such as “Goa trip”. See [Tags](tags.md).
- “Mark as recurring” starts a [recurring payment](recurring.md).

## Where it is in the code

| Part | File |
| --- | --- |
| The list and its totals | `backend/app/Services/Transactions/TransactionService.php`, `backend/app/Filters/Transactions/` |
| Change a category, split | `backend/app/Services/Transactions/RecategorizeService.php` |
| Transfers | `backend/app/Services/Transactions/TransferService.php` |
| Entries added by hand | `backend/app/Services/Transactions/ManualEntryService.php` |
| “Same payment?” | `backend/app/Services/Reconciliation/EntryMatcher.php`, for several entries `EntryGrouper.php`. Both use `NearbyRows.php` for the days, direction and account |
| “Different payment” | `backend/app/Services/Reconciliation/DifferentPayments.php` |
| Screen | `frontend/src/features/transactions/` |
| Tables | `bank_transactions`, `journal_entries`, `journal_lines`, `grouped_entries`, `different_payments` |

## Questions you may be asked

**Can I change the amount of a bank row?** No. The bank's values are the proof that the books are right. You can only say what the payment was for.
