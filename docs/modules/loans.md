# Loans

**In one sentence:** when each loan ends, what it still costs you, and what you save by paying extra.

## Example

You owe ₹20,00,000 on a home loan at 8.5% a year, and the EMI is ₹25,000. An **EMI** is the fixed amount you pay each month. It has two parts:

| Part of the first EMI | Amount | What it does |
| --- | --- | --- |
| Interest | ₹14,166.67 | The price of borrowing. It lowers nothing |
| The rest | ₹10,833.33 | Lowers what you owe |

Next month you owe a little less, so the interest is a little lower and more of the EMI pays the loan back. That is why paying extra early helps so much: every extra rupee lowers what you owe at once, and you pay no interest on it for all the years that are left.

With ₹1,00,000 paid now and ₹5,000 extra each month, this loan ends 2 years 10 months sooner and costs ₹3,31,649.61 less interest.

## How it works

1. You type four things from your loan statement: what you still owe (banks say “outstanding principal”) and on which day, the yearly interest, the EMI, and the day it is paid.
2. The app takes off each EMI after that day by itself. So the amount goes down each month without typing.
3. “What if I pay extra?” works out the loan twice, once as it is and once with your extra payments, and shows the difference year by year. Nothing is saved, so try as many amounts as you like.

The interest of a month is what you owe × the yearly rate ÷ 12, rounded to a paisa.

## Rules worth knowing

- **It is an estimate.** Banks may count interest by the day, and a rate can change. Now and then, type the new amount from your statement and the day it is for. It should be very close.
- It assumes that every EMI is paid on time. It doesn't look at your bank rows, so a missed or extra payment has to be typed as a new amount.
- The EMI stays the same when you pay extra, and the loan ends sooner. Some banks lower the EMI instead, which saves less, so tell them what you want.
- A fee for paying early is not counted, and neither are tax benefits.
- An EMI that hardly covers the interest is refused, because the loan would not end within 50 years.
- An EMI on the 31st is paid on the last day of a shorter month.
- A loan here changes no payment, budget or ledger entry. [Net worth](net-worth.md) has its own value for loans, which you type there.
- The dashboard has a Loans block with what you still owe. It is always as of today, and leaves out loans that are paid back.

## Where it is in the code

| Part | File |
| --- | --- |
| Month by month, interest and due days | `backend/app/Services/Loans/LoanSchedule.php` |
| What is owed today, and paying extra | `backend/app/Services/Loans/LoanService.php` |
| Refusing an EMI that is too small | `backend/app/Http/Requests/Loans/SaveLoanRequest.php` |
| Screen, dialog and planner | `frontend/src/features/loans/` |
| Dashboard block | `backend/app/Widgets/LoansWidget.php` and `frontend/src/widgets/LoansWidget.tsx` |
| Table | `loans` (only what you typed; the rest is worked out each time) |

## Questions you may be asked

**Why doesn't it read my EMIs from the bank statement?** A statement shows the ₹25,000 but not how much of it was interest, nor what is still owed. Only the loan papers say that.

**Why is it not in the ledger?** The ledger holds what really happened. The months ahead are a plan.

**Should I pay extra, or invest the money?** The app doesn't answer that. It only shows what paying extra saves.
