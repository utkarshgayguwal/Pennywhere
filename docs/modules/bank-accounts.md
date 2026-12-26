# Bank accounts

**In one sentence:** you list your real accounts here, and each gets its own place in the ledger. Do this first, because a statement can only be imported into an account.

## Example

You add “SBI salary” with the last known balance of ₹10,000 on 1 April. The ledger gets an account of that name and an opening entry of ₹10,000. When you spend ₹250, the app knows that ₹9,750 is left.

## How it works

1. You choose the bank and a name. The account number is optional, and is stored encrypted. Screens show only its last four digits.
2. The app creates a ledger account under “Bank accounts” that holds the balance.
3. The money the account started with is posted as an **opening balance**. You can type it, but your earliest statement replaces it, because the bank knows better.
4. When you later import an even older statement, the opening balance moves back to that date.

## Rules worth knowing

- After the first statement, the opening balance can't be typed any more.
- An account that has statements, transfers or your own entries can't be deleted, because its history would lose one side.
- When an account number is saved, a statement of another account is refused. This catches the wrong PDF.
- A transfer that reached the account before its first statement is already in the bank's opening balance. The app takes it off the opening entry, so it doesn't count twice.
- A new name for an account changes only the label, so it is allowed even in a closed month.

## Where it is in the code

| Part | File |
| --- | --- |
| Add, change, delete | `backend/app/Services/Accounts/BankAccountService.php` |
| Opening balance | `backend/app/Services/Ledger/OpeningBalanceService.php` |
| Screen | `frontend/src/features/settings/AccountsPage.tsx` |
| Tables | `banks` (supported banks), `bank_accounts`, `ledger_accounts` |

## Questions you may be asked

**Where does the opening balance come from in the books?** Every entry needs two sides. The money goes to your bank account and comes from an account called “Opening balances”, which means “what I had before I started counting”.
