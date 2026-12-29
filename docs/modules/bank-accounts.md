# Bank accounts

**In one sentence:** you list your real accounts here, and each gets its own place in the ledger. Do this first, because a statement can only be imported into an account.

## Example

You add “SBI salary” with the last known balance of ₹10,000 on 1 April. The ledger gets an account of that name and an opening entry of ₹10,000. When you spend ₹250, the app knows that ₹9,750 is left.

## How it works

1. You choose the bank and a name. The account number is optional, and is stored encrypted. Screens show only its last four digits.
2. The app creates a ledger account under “Bank accounts” that holds the balance.
3. The money the account started with is posted as an **opening balance**. You can type it, but your earliest statement replaces it, because the bank knows better.
4. When you later import an even older statement, the opening balance moves back to that date.

## Your own UPI IDs

Press “UPI IDs” beside an account and save the UPI IDs that pay into it. The app then knows that money sent there is still yours.

**Example:** you send ₹500 from SBI to your own `asha.sample@indus`. Without the saved ID, this looks like ₹500 of spending until you import the IndusInd statement or mark it by hand. With it, the preview shows “Transfer between your accounts” at once. When the IndusInd statement comes later, its row joins the same entry.

- **A statement that waits for review** changes as soon as you save or remove an ID. A category that you chose yourself stays.
- **Payments already in your ledger** don't change by themselves. The dialog says how many there are, and one button marks them all as transfers. If one is in a closed month, none is changed.
- **SBI cuts UPI IDs** to 8 to 10 characters, such as `asha.sampl`. So the app also looks at the bank code that SBI prints beside it, and both have to fit. If two of your accounts fit, it doesn't guess.
- If one app ID pays into another account later, remove it here and save it for that account. Old payments stay as they are.
- “Not a transfer” on the Transactions screen undoes a single payment.

## Rules worth knowing

- UPI IDs are stored encrypted. An admin and a connected AI app never get them.
- A UPI ID can be saved for one of your accounts only, because its money goes to one account.

- After the first statement, the opening balance can't be typed any more.
- An account that has statements, transfers or your own entries can't be deleted, because its history would lose one side.
- When an account number is saved, a statement of another account is refused. This catches the wrong PDF.
- A transfer that reached the account before its first statement is already in the bank's opening balance. The app takes it off the opening entry, so it doesn't count twice.
- A new name for an account changes only the label, so it is allowed even in a closed month.

## Where it is in the code

| Part | File |
| --- | --- |
| Add, change, delete | `backend/app/Services/Accounts/BankAccountService.php` |
| Your UPI IDs | `UpiIdService.php` beside it, and `OwnUpiIds.php` for the comparison |
| Opening balance | `backend/app/Services/Ledger/OpeningBalanceService.php` |
| Screen | `frontend/src/features/settings/AccountsPage.tsx` and `UpiIdsDialog.tsx` |
| Tables | `banks` (supported banks), `bank_accounts`, `upi_ids`, `ledger_accounts` |

## Questions you may be asked

**Can the app move money with my UPI ID?** No. It only compares it with the text on your statements. It never asks for a UPI PIN.

**Where does the opening balance come from in the books?** Every entry needs two sides. The money goes to your bank account and comes from an account called “Opening balances”, which means “what I had before I started counting”.
