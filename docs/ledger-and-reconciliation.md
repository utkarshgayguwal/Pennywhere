# Ledger, reconciliation and month close

In this file "you" means the person using the app.

## Core rules

- A category **is** a ledger account (`ledger_accounts`). Simple view shows "Food"; accountant view shows the same row as an expense account.
- Bank lines (`bank_transactions`) and ledger entries (`journal_entries`, `journal_lines`) are stored separately. The bank's own values are never edited.
- Every entry balances: total debits equal total credits.
- A transfer between your own accounts is one entry and never counts as spending. Buying mutual funds or stocks moves money into an asset, so it is not spending either.
- Money lent to a person moves into an account for that person, and comes out when they give it back. It is neither spending nor income.
- A refund cancels the original spending. It is not income.
- A starter chart of accounts is created at sign-up and is fully editable: assets (bank, cash, wallet, investments), liabilities (credit cards, loans), equity, income (salary, allowance from family, interest, dividends) and expenses (the categories).

## What a ledger entry looks like

Each entry says where money left and where it went. These amounts are examples.

| What happened | Money went to | Money left | Counts as spending? |
| --- | --- | --- | --- |
| Swiggy order, ₹450 | Food | Savings account | Yes |
| Mutual fund SIP, ₹5,000 | Mutual funds (you still own it) | Savings account | No, but shown in fixed monthly outflow |
| Credit card bill, ₹8,200 | Credit card (reduces what you owe) | Savings account | No, the card purchases already counted |
| Salary, ₹60,000 | Savings account | Salary (income) | No |

## Reading the ledger as an accountant

- **Debit and credit** are only the two sides of an entry. Debit (Dr) is where money went, credit (Cr) is where it came from. A ₹450 Swiggy order is a debit of Food and a credit of the savings account.
- **The general ledger** is the list of entries of one account, with the balance after each.
- **The trial balance** lists the balance of every account on one day, debits and credits in separate columns. Both must add up to the same total. If they do, no entry is missing a side. It can't show a wrong category, because the amount is still there, only under another name.
- Balances count from the first entry, also for income and expenses. The app does not reset them at the end of a year.

## Reconciling, in plain words

Reconciling means proving your records and the bank tell the same story. It catches a missing statement, a cash note entered twice, or a transfer seen from only one side.

| Match type | Test | What the app does |
| --- | --- | --- |
| Exact | Same amount, within 2 days, same UPI, UTR or cheque reference | Accepts it |
| Likely | Same amount, within 7 days, similar description | Suggests it for one-click approval |
| Grouped | One bank payment equals several entries, such as a card bill | Suggests the group |
| None | Nothing fits | Lists it under “only in bank” or “only in my records” |

The screen counts the difference down to ₹0.00. At zero you can close the month, which makes it read-only.

**Built so far:** the check of every account's balance at a month end (below), likely matches and grouped matches. An entry added by hand has no reference number, so there is nothing to make an exact match with, and the app always asks. A difference comes from a missing statement, or from a transfer or payment you added that the bank does not show.

**How the balance check works** (`Services/Reconciliation/BankBalanceCheck.php`)

- *Your records* is the account's balance in the ledger at the end of the month. *Bank* is the balance the bank printed beside its last row by then.
- When they differ, the app looks for the place where a printed balance does not follow from the one before it, and names the dates between which rows are missing.
- Rows are followed in the order the bank printed them (Post Date where there is one). A row that counts from an earlier day than it was printed is allowed for.
- A transfer between two own accounts has one date in the ledger. When the second bank shows it only after the month end, the app calls it “on the way” and does not count it as a difference.
- A transfer you marked, or a payment you added, that is missing from the account's statements is listed under that account when it does not agree.
- The app can't know whether an account had more payments after its newest row, so it mentions that and does not block.

## Entries added by hand

Example: on 9 April you write down ₹500 for petrol, paid from SBI. The statement shows ₹500 leaving on 10 April. Both are the same payment, so it must count once (`Services/Reconciliation/EntryMatcher.php`).

- A row is suggested when it has the same bank account, amount and direction, at most 7 days apart. The three nearest are shown.
- It is also suggested when the entry names another account, such as cash for what was a UPI payment, but then at most 1 day apart. “Same payment” corrects the account. A cash withdrawal is never suggested for something paid in cash.
- “Same payment” makes them one entry, with your words and category and the bank's date. The shop is remembered with that category, as with any category you choose.
- “Different payment” is kept in `different_payments` as a pair of one entry and one bank row, and the app no longer asks about that pair. It changes no amount, so a closed month allows it. A set of entries is not suggested again when each of them has this answer for the row.
- “Not the same payment” makes them two again.
- A matched entry can't be edited or deleted, because it follows the bank. Its category can still change.
- A payment dated before the account's first statement is already in its opening balance, so the app takes it off the opening entry.
- Adding, changing, deleting and matching are refused in a closed month, and listed when the month was closed before.

## Several entries, one bank row

Example: you write down ₹200 for vegetables and ₹300 for petrol, and the statement shows one row of ₹500 (`Services/Reconciliation/EntryGrouper.php`).

- The app suggests a set only when the entries name the row's own account, at most 10 of them are near the row, and exactly one choice of them adds up to it. With more, some add up by chance. The user can choose other sets.
- The bank row's entry is divided between the categories of the entries, and those entries leave the ledger. So the bank's amount counts once, and the entry still balances.
- What the user wrote is kept in `grouped_entries`: day, words, amount, category and account. “Not the same payment” makes entries of them again. The bank row keeps its categories.
- Nothing is remembered for the shop, as with any split.
- Refused when the row's month or the month of any of the entries is closed.

## Split payments

Example: a supermarket bill of ₹1,000 is ₹700 of groceries and ₹300 for the house. The bank shows one row, and the entry gets three lines: ₹1,000 leaves the bank, ₹700 goes to Groceries and ₹300 to Home. A loan EMI works the same way: the part that pays back the loan is not spending, the interest is (`RecategorizeService::split`, `LedgerService::divide`).

- The parts always add up to the bank's amount, which never changes. The last part gets what the others leave.
- Each category is used once, with at most 20 parts. One part makes it an ordinary payment again.
- A refund of the full amount over UPI is divided the same way, also when it arrives later.
- Nothing is remembered for the shop, because the next bill is divided differently.
- A list filtered by category shows the whole payment, but its total counts only the part in that category, so it agrees with the dashboard.
- A split payment can't be marked as a transfer, changed together with others, or separated from an entry added by hand, until it has one category again.
- Merging two categories of one payment joins their parts.
- Entries added by hand can't be split. Add one entry for each part.

## Transfers marked by hand

Example: you send ₹500 from SBI to IndusInd by NEFT. SBI shows ₹500 going out, IndusInd shows ₹500 coming in, and nothing was spent. Marking either row as a transfer makes both one entry (`Services/Transactions/TransferService.php`).

- The other bank's row is the one with the same amount in the opposite direction, at most 5 days apart, nearest day first. Two different UPI numbers are never the same payment.
- If that row is already imported, both rows share one entry at once. If not, it joins when its statement is imported, and the preview shows it as a transfer.
- A bank's opening balance already includes transfers that arrived before its first statement. The app takes them off the opening entry, so that money is not counted twice.
- “Not a transfer” gives each row its own uncategorized entry again.
- Marking and undoing are refused while a month they touch is closed. An account with marked transfers can't be deleted.

## Closing and reopening a month

Each user closes and reopens their own months, and closing is optional. An app admin can do neither. It works like this:

1. You import November’s statements and everything matches the bank.
2. You press “Close November”. Its entries can no longer be changed by accident, so your November total stays the same.
3. In January you notice a wrong category in November. You press “Reopen”, give a reason, fix it and close it again.

The app keeps a list of everything changed after a month was first closed. If a late statement contains rows for a closed month, it asks you to reopen that month first.

Rules in the app:

- A month can be closed when it is over and every account with a statement agrees with the bank. Uncategorized transactions and waiting statements are shown first, but don't block it.
- While it is closed, these are refused: changing a category, merging a category used in it, adding rows, and moving an opening balance that is in it. Renaming an account or a category is allowed, because no amount moves.
- `MonthLock` is the one place that decides this. Everything that writes to the ledger must ask it, inside the same database transaction, and record the change for months that were closed before.

**How similar apps do it**

| App | After reconciling or closing | Who can change it |
| --- | --- | --- |
| [Actual Budget](https://actualbudget.org/docs/accounts/reconciliation) | Transactions lock; a warning appears before an edit | Not stated |
| [YNAB](https://support.ynab.com/en_us/reconciling-accounts-a-guide-BJFE3fHys.md) | Transactions stay marked reconciled for good | No way to undo it |
| [QuickBooks](https://quickbooks.intuit.com/learn-support/en-global/help-article/customer-company-settings/edit-closed-books/L76xHuaZ5_ROW_en) | Books close on a date; a report lists later changes | The business’s own admin sets the date and password |
| [Xero](https://wise-sync.freshdesk.com/support/solutions/articles/36000041312-faq-setting-and-working-with-lock-dates-in-xero) | A lock date stops edits to earlier dates | The business’s adviser sets or removes it |

In QuickBooks and Xero that person works for the business whose books they are. Here, each user’s books are their own, so the user has that role. The app admin is closer to QuickBooks’ own staff.
