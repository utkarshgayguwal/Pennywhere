# Net worth

**In one sentence:** everything you own, less everything you owe, today and at the end of each month.

## Example

| You own | | You owe | |
| --- | --- | --- | --- |
| SBI | ₹60,000 | Loan | ₹1,00,000 |
| Mutual funds | ₹1,40,000 | | |
| **Total** | **₹2,00,000** | **Total** | **₹1,00,000** |

Your net worth is ₹1,00,000. A salary raises it and a dinner lowers it. An SIP changes nothing on the day you pay it, because the money only moves from your bank to your fund. It can be below zero, which is common with a home or education loan.

## Where the numbers come from

- **Bank accounts:** from the statements. You can't type a value for these.
- **Cash and wallets:** what went in, less what went out.
- **People:** from [Who owes what](people.md). Whoever owes you is under “You own”, and whoever you owe is under “You owe”.
- **Investments, loans and cards:** the ledger only knows your payments. It can't know that your fund grew or how much of a loan is left. So you type that yourself with “Add a value” or “Set value”.

## How a typed value works

A value is an amount on a day. Payments move it from there, in both directions:

*You say that your fund was worth ₹12,500 on 20 May, and you pay ₹1,000 into it on the 5th of each month.*

| End of | Counted | Why |
| --- | --- | --- |
| April | ₹11,500 | Before the payment of 5 May |
| May | ₹12,500 | Your value |
| June | ₹13,500 | One payment more |

Type a new value now and then, such as once a month from your fund's app. Older months keep the older value. A second value for the same day corrects the first.

## Rules worth knowing

- **“Not known”** appears when you paid back a loan or a card but never said how much you owe. It counts as ₹0.00 until you do. The same happens when more left your cash than went in.
- **A loan payment lowers what you owe by the whole amount**, although a part of it is interest. Type what the bank says you still owe from time to time to correct that.
- **A bank account's opening balance counts for earlier months too.** Otherwise your net worth would seem to jump in the month its first statement starts.
- **For something bought after your records began**, also enter ₹0 for a day before you bought it, if you typed a higher value than you paid. Looking back only takes off payments, so the profit would otherwise show in earlier months too.
- **Something else you own**, such as gold or a house: add a category for it under Investments, then give it a value.
- **Sold it or paid it off without a payment in the app?** Enter ₹0.
- A value changes no spending, budget or ledger entry, so closed months allow it. It can change the net worth shown for past months.
- The [Loans](loans.md) screen has its own numbers and doesn't change this one. After you update a loan there, set its value here too.
- [Goals](goals.md) use the same amounts, so a new value changes them too.
- The chart goes back 24 months at most.
- Merging two investment categories adds their values together. A category with a value can be archived, but not deleted.

## Where it is in the code

| Part | File |
| --- | --- |
| Adding up, values, looking back | `backend/app/Services/NetWorth/NetWorthService.php` |
| Dashboard block | `backend/app/Widgets/NetWorthWidget.php` and `frontend/src/widgets/NetWorthWidget.tsx` |
| Screen, chart and dialog | `frontend/src/features/networth/` |
| Table | `account_valuations` (account, day, amount). Everything else comes from the ledger |

## Questions you may be asked

**Why does the Ledger screen show another amount for my fund?** The ledger shows what you paid into it. Net worth shows what it is worth. The difference is your profit or loss so far.

**Why isn't that profit income?** Nobody has paid you yet, and tomorrow it can be less.
