# Ledger, reconciliation and month close

In this file "you" means the person using the app.

## Core rules

- A category **is** a ledger account (`ledger_accounts`). Simple view shows "Food"; accountant view shows the same row as an expense account.
- Bank lines (`bank_transactions`) and ledger entries (`journal_entries`, `journal_lines`) are stored separately. The bank's own values are never edited.
- Every entry balances: total debits equal total credits.
- A transfer between your own accounts is one entry and never counts as spending. Buying mutual funds or stocks moves money into an asset, so it is not spending either.
- A refund cancels the original spending. It is not income.
- A starter chart of accounts is created at sign-up and is fully editable: assets (bank, cash, wallet, investments), liabilities (credit cards, loans), equity, income (salary, interest, dividends) and expenses (the categories).

## What a ledger entry looks like

Each entry says where money left and where it went. These amounts are examples.

| What happened | Money went to | Money left | Counts as spending? |
| --- | --- | --- | --- |
| Swiggy order, ₹450 | Food | Savings account | Yes |
| Mutual fund SIP, ₹5,000 | Mutual funds (you still own it) | Savings account | No, but shown in fixed monthly outflow |
| Credit card bill, ₹8,200 | Credit card (reduces what you owe) | Savings account | No, the card purchases already counted |
| Salary, ₹60,000 | Savings account | Salary (income) | No |

## Reconciling, in plain words

Reconciling means proving your records and the bank tell the same story. It catches a missing statement, a cash note entered twice, or a transfer seen from only one side.

| Match type | Test | What the app does |
| --- | --- | --- |
| Exact | Same amount, within 2 days, same UPI, UTR or cheque reference | Accepts it |
| Likely | Same amount, within 7 days, similar description | Suggests it for one-click approval |
| Grouped | One bank payment equals several entries, such as a card bill | Suggests the group |
| None | Nothing fits | Lists it under “only in bank” or “only in my records” |

The screen counts the difference down to ₹0.00. At zero you can close the month, which makes it read-only.

## Closing and reopening a month

Each user closes and reopens their own months, and closing is optional. An app admin can do neither. It works like this:

1. You import November’s statements and everything matches the bank.
2. You press “Close November”. Its entries can no longer be changed by accident, so your November total stays the same.
3. In January you notice a wrong category in November. You press “Reopen”, give a reason, fix it and close it again.

The app keeps a list of everything changed after a month was first closed. If a late statement contains rows for a closed month, it asks you to reopen that month first.

**How similar apps do it**

| App | After reconciling or closing | Who can change it |
| --- | --- | --- |
| [Actual Budget](https://actualbudget.org/docs/accounts/reconciliation) | Transactions lock; a warning appears before an edit | Not stated |
| [YNAB](https://support.ynab.com/en_us/reconciling-accounts-a-guide-BJFE3fHys.md) | Transactions stay marked reconciled for good | No way to undo it |
| [QuickBooks](https://quickbooks.intuit.com/learn-support/en-global/help-article/customer-company-settings/edit-closed-books/L76xHuaZ5_ROW_en) | Books close on a date; a report lists later changes | The business’s own admin sets the date and password |
| [Xero](https://wise-sync.freshdesk.com/support/solutions/articles/36000041312-faq-setting-and-working-with-lock-dates-in-xero) | A lock date stops edits to earlier dates | The business’s adviser sets or removes it |

In QuickBooks and Xero that person works for the business whose books they are. Here, each user’s books are their own, so the user has that role. The app admin is closer to QuickBooks’ own staff.
