# Database design

MySQL. This is the agreed design. Tables are added stage by stage; `backend/database/migrations` shows which exist.

The design has 30 app tables, plus the role tables that Spatie’s package creates. Every money column is DECIMAL(15,2). Every table that holds a user’s data carries `user_id`, so one person’s records can’t mix with another’s.

## People and accounts

| Table | Holds | Main columns |
| --- | --- | --- |
| `users` | Sign-in and profile | name, email, password (hashed), email_verified_at, status, last_login_at |
| `personal_access_tokens` | Tokens of the AI apps a user has connected | tokenable (the user), name, token (hashed), abilities, last_used_at, expires_at |
| `passkeys` | Ways to sign in without a password | user_id, name, credential_id, credential (only the public half of the key), last_used_at |
| `banks` | Supported banks, shared by everyone | name, parser_key, is_active |
| `bank_accounts` | Your real accounts and cards | bank_id, ledger_account_id, nickname, account_number (encrypted), last_four, opening_balance, opening_date |
| `ledger_accounts` | Chart of accounts and categories together | parent_id, code, name, type, subtype, colour, icon, is_system, archived_at |
| `upi_ids` | Your own UPI IDs, used to spot transfers | bank_account_id, upi_id (encrypted), lookup_hash |

`type` is asset, liability, equity, income or expense. `subtype` covers bank, cash, wallet, credit card, loan, investment and person (someone you lend to or borrow from; below zero when you owe them). Sub-categories such as Food > Groceries use `parent_id`.

## Import and categories

| Table | Holds | Main columns |
| --- | --- | --- |
| `statement_imports` | One row per uploaded PDF | bank_account_id, file_hash, period_start, period_end, opening_balance, closing_balance, balance_difference, balance_breaks, status, new_rows, duplicate_rows, error_message |
| `import_failures` | Statements that could not be read, for the admin screen; kept after a retry or discard | user_id, bank_id, reason (without digits), created_at |
| `bank_transactions` | The bank’s own lines, never edited | statement_import_id, bank_account_id, transaction_date, post_date, narration, reference, upi_number, direction, amount, balance_after, row_hash, source_page, merchant_id, ledger_account_id, journal_entry_id, category_source |
| `merchants` | Clean names, such as “Swiggy” | name, kind (shop or person), default_ledger_account_id |
| `merchant_aliases` | Bank text that means that merchant | merchant_id, match_type, pattern |
| `categorization_rules` | Your keyword and pattern rules | priority, field, operator, value, ledger_account_id, is_active |

## Ledger and reconciliation

| Table | Holds | Main columns |
| --- | --- | --- |
| `journal_entries` | One event, such as a purchase | entry_date, description, source, own_account_id (entries added by hand: the cash, card or bank side), status, reverses_entry_id |
| `journal_lines` | The two or more sides of that event | journal_entry_id, ledger_account_id, debit, credit |
| `reconciliations` | One account for one period | bank_account_id, period_start, period_end, bank_balance, ledger_balance, difference, status |
| `grouped_entries` | Entries added by hand that were together one bank row, kept as they were written so that they can go back | bank_transaction_id, own_account_id, ledger_account_id, entry_date, description, amount |
| `different_payments` | The answer that an entry added by hand is not a certain bank row, so that the app does not ask again; one per pair | journal_entry_id, bank_transaction_id |
| `reconciliation_matches` | Which bank line matches which ledger line | reconciliation_id, bank_transaction_id, journal_line_id, match_type, amount, status |
| `accounting_periods` | Months closed at least once; a month without a row was never closed | year, month, status, closed_at |

## Planning and history

| Table | Holds | Main columns |
| --- | --- | --- |
| `recurring_items` | SIPs, EMIs, recharges, subscriptions | merchant_id, kind, frequency, status. Its payments point to it with `recurring_item_id` on `bank_transactions`; the amount, category and next date are worked out from them |
| `budgets` | A limit per category. A change adds a row, so earlier months keep the limit they had | ledger_account_id, period_type (month or year), amount (empty: the budget stopped), starts_on |
| `audit_logs` | Who changed what, and when. So far: closing, reopening, every change to a month after it was first closed, and each time an admin looked at money that a user allowed | actor_id, accounting_period_id, action, record_type, record_id, changes, created_at |

## Customization

| Table | Holds | Main columns |
| --- | --- | --- |
| `dashboards` | Each named dashboard | name, date_range, is_default |
| `dashboard_widgets` | The blocks on it | dashboard_id, type, position, size; later measure, group_by, filters, chart_type |
| `saved_views` | Saved filters and reports | screen, name, filters (as in the address of that screen, sorting included) |
| `user_settings` | Features on or off, periods, display | key, value |
| `statement_layouts` | How to read a bank’s columns (future scope) | bank_id, column_map, date_format, version |

## Richer features and access

| Table | Holds | Main columns |
| --- | --- | --- |
| `tags` | Labels such as “Goa trip”, each name once per user | name |
| `journal_entry_tag` | Which entries carry which tag. Both rows of a transfer share one entry, so also its tags | journal_entry_id, tag_id |
| `account_valuations` | What an investment was worth, or a loan still was, at the end of a day; one per account and day | ledger_account_id, valued_on, amount |
| `goals` | Savings targets | name, target_amount, target_date, ledger_account_id, counts_all (everything in the account, or only what was set aside) |
| `goal_savings` | What was set aside for a goal, below zero when taken out again | goal_id, saved_on, amount |
| `loans` | Loans for the planner, as typed from the bank's papers | name, owed_amount, owed_on, yearly_rate, emi, emi_day |
| `planned_amounts` | Money expected in the forecast that the past can't show | name, direction, amount, month (its first day), is_monthly |
| `alert_rules` | What you changed about a kind of alert, one row for each | type, limit_value, is_active |
| `read_alerts` | Alerts you have read. The alerts themselves are worked out each time | alert_key (what it is about), read_at |
| `access_grants` | An admin's request to see your money, and your answer | admin_id, scope, reason, granted_at, expires_at, declined_at, revoked_at |

Splitting a transaction needs no extra table: one bank line simply gets several ledger lines.

## Rules the database and backend enforce

- **Entries balance.** Debits equal credits in every entry, or it isn’t saved.
- **Duplicates are blocked.** A unique key covers bank account and `row_hash` (date, amount, direction, narration, reference, balance). Where a statement has no running balance, the hash also counts repeats on the same day.
- **Transfers are paired.** When both of your accounts show the same transfer, the second line links to the first entry, so both rows carry the same `journal_entry_id`. A transfer marked by hand works the same way; until the other bank's row is imported, only one row has that entry.
- **Closed months stay closed.** A correction becomes a reversing entry in an open month, unless you reopen the month.
- **Categories in use are archived, not deleted,** so old reports still add up.
- **PDF passwords never reach the job queue.** The file is opened during upload, and only the extracted text goes to the background job, which is encrypted.
- **PDFs are never stored.** They are read during upload and thrown away. A setting to keep them can come later.
- **Audit logs leave out encrypted values,** and admins can read financial entries in them only when the access rule allows it.

## Notes for writing the migrations

- "Never edited" for `bank_transactions` means the bank's own values: date, narration, reference, direction, amount and balance. The app's `merchant_id`, `ledger_account_id`, `journal_entry_id` and `category_source` can change. The one difference from the PDF is that full account numbers inside a narration are masked before the row is first saved.
- `bank_transactions.journal_entry_id` is the ledger entry a bank line was posted to. It is empty until the import is confirmed. Index it but **never make it unique**: both sides of a transfer between a user's own accounts share one entry. Where one bank line covers several entries added by hand, its entry is split between their categories and `grouped_entries` keeps what the user wrote. `reconciliation_matches` is not needed so far.
- An entry added by hand has `source` `manual`. While it has no bank row, the transaction list shows it as a row of its own. A matched bank row points to it with `journal_entry_id`, and the row's former entry is deleted, so `reconciliation_matches` is not needed for one-to-one matches.
- `bank_transactions.ledger_account_id` is only the category chosen in the preview. After import the journal entry is the source of truth: reports, totals and the transaction list read the category from `journal_lines`, and later category changes are made there.
- `transaction_date` is the date the app uses. `post_date` is filled only when the bank prints a second date. For SBI, `transaction_date` is the Value Date and `post_date` is the Post Date.
- `row_hash` is keyed with the app key and made before masking, because the full narration can hold an account number. It ignores spaces. Changing `APP_KEY` would stop old rows from being recognised as duplicates.
- `upi_number` is the 12-digit number inside the narration. It pairs transfers and links refunds.
- `merchants.kind` is `shop` only when the UPI ID looks like a business one, such as a Paytm QR. Anything else is `person`, so the app asks before remembering.
- `merchant_aliases.pattern` is the UPI ID, with the name in front where the bank shortens the ID (SBI). A phone number, or the email name in Google Pay's `@ok…` IDs, stands for all UPI IDs of that person. It ignores spaces and capitals.
- `categorization_rules.operator` is `contains` or `starts_word`. Short keywords use `starts_word`, so “uber” doesn't match “Kuber”. The starter rules are copied to each user when they register.
- Discarding a preview deletes merchants seen only there, unless a category was remembered for them.
- Add the tables stage by stage (see `docs/build-plan.md`), not all 30 at once. Ledger tables belong to stage 1, because importing posts entries.
- Encrypted columns can't be searched. That is why `upi_ids` has `lookup_hash` and `bank_accounts` has `last_four`.
- The app finds the accounts it depends on by `code`, listed in `Enums/SystemAccount.php`: Bank accounts, Opening balances, Uncategorized and Uncategorized income. Users can rename them but not archive or delete them.
- Money in with no category goes to “Uncategorized income”, so it doesn't reduce the spending total.
- Categories nest two levels deep, such as Food > Groceries.
- Lists that users can change live in tables. Only fixed lists, such as account type, are PHP enums.
