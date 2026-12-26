# Month close

**In one sentence:** you check that the app and the bank agree on a month, and then lock it so that it stays right.

## Example

At the end of April the app says that SBI should hold ₹9,250. The bank's last row in April says ₹9,150. The difference is ₹100, so a payment is missing. The screen names the dates between which it happened. You import that statement, the difference becomes ₹0.00, and you close April.

## Why close a month?

- **You catch mistakes early:** a missing statement, a cash note entered twice, a transfer seen from one side.
- **Your numbers stay put.** If you told someone that April cost ₹20,000, it still does in June.
- It is optional. Everything else works without it.

## How it works

1. **Your records** is the balance of the account in the ledger at the end of the month.
2. **Bank** is the balance the bank printed beside its last row by then.
3. When they differ, the app looks for the gap: a printed balance that doesn't follow from the one before. It also lists payments you added or transfers you marked that the bank doesn't show.
4. “Worth checking first” names payments without a category and statements still waiting. These don't stop you.
5. Once every difference is ₹0.00 and the month is over, you can close it.

## What closing does

- Refused in a closed month: changing a category, splitting, marking transfers, adding or deleting entries, and importing new rows for it.
- Tags still can change, because they move no money.
- To change something, **reopen** the month and give a reason. Then close it again.
- From the first closing on, the app lists everything that changed in that month, with the date.

## Rules worth knowing

- A transfer can leave one bank on 30 April and reach the other on 1 May. The app calls that “on the way”, not a difference.
- Only you can close or reopen your months. An admin can't.
- An account without a printed balance by then shows “No statement” and doesn't block closing.

## Where it is in the code

| Part | File |
| --- | --- |
| Compare with the bank | `backend/app/Services/Reconciliation/BankBalanceCheck.php` |
| Close and reopen | `backend/app/Services/Ledger/MonthCloseService.php` |
| The lock and the list of changes | `backend/app/Services/Ledger/MonthLock.php` |
| Screens | `frontend/src/features/months/` |
| Tables | `accounting_periods` (closed months), `audit_logs` (later changes) |

## Questions you may be asked

**How can you be sure nothing slips past the lock?** Everything that writes to the ledger asks `MonthLock` first, within the same database step. If the month is closed, the whole change is undone.
