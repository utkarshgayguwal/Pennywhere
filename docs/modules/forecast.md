# Forecast

**In one sentence:** what your bank accounts will probably hold at the end of each coming month.

## Example

Your statements reach 28 November, and your accounts held ₹48,000 then.

| | |
| --- | --- |
| In the accounts now | ₹48,000 |
| plus what usually comes in | ₹40,000 |
| less recurring payments due in December | ₹5,000 |
| less your usual other payments | ₹27,000 |
| **Expected at the end of December** | **₹56,000** |

January starts from ₹56,000 and goes on the same way. If a month ends below zero, the screen says in red when your money would run out.

## Where the numbers come from

- **Usual** is the average of the last 3 full months in your statements. With only 1 or 2 full months, it uses those.
- **Recurring payments** come from [Recurring payments](recurring.md), on their real due dates. So a yearly insurance shows in its own month, and a payment you marked as stopped is not expected any more. They are left out of “other payments”, so nothing counts twice.
- **Other payments** is everything else that leaves your bank accounts: shopping, cash withdrawals, card bills, and investments that are not recurring.
- **Planned** is what you add yourself, because the past can't show it: a bonus, a laptop, a raise.

## Rules worth knowing

- **Only bank accounts count.** Cash, wallets and funds are left out. Moving money between your own bank accounts changes nothing.
- **Statements arrive late, and that is fine.** If yours end in November and it is already January, December is estimated too and marked “not in your statements yet”. With more than 2 whole months missing there is no forecast, because it would mostly be a guess.
- **A month that is half known** only adds the rest. *You usually spend ₹27,000 and the statement shows ₹20,000 so far, so ₹7,000 is still expected.*
- A month counts as complete when your statements reach one of its last 5 days.
- The first month of your records counts as full only when it starts in the first 7 days.
- **With several banks**, the newest statement decides how far your records reach. Import all of them up to the same month, or the forecast misses the payments of the others.
- **A monthly plan is only the change.** For a raise from ₹40,000 to ₹45,000, enter ₹5,000. Once the raise is in your statements it slowly becomes part of the usual amount, and the plan counts less by itself. After 3 months you can remove it.
- One unusual month, such as a big hospital bill, pulls the average up for the next 3 months.
- Within a month your balance can be lower than at its end, for example just before your salary.
- The dashboard has a Forecast block for the next 3 months. It starts from today, whatever period you choose there.
- A forecast changes no payment, budget or ledger entry.

## Where it is in the code

| Part | File |
| --- | --- |
| Usual amounts and the coming months | `backend/app/Services/Forecast/ForecastService.php` |
| What came into and left the bank accounts | `backend/app/Services/Forecast/BankMovements.php` |
| Due dates of recurring payments | `backend/app/Services/Recurring/RecurringSchedule.php` |
| Screen, chart and dialog | `frontend/src/features/forecast/` |
| Dashboard block | `backend/app/Widgets/ForecastWidget.php` and `frontend/src/widgets/ForecastWidget.tsx` |
| Table | `planned_amounts` (what you add yourself; the rest is worked out each time) |

## Questions you may be asked

**Does it use AI?** No. It is an average, due dates and what you planned.

**Is my loan in it?** Only if its EMI is one of your recurring payments, or part of your usual months. The [Loans](loans.md) screen itself is not read.

**How is this different from “free to spend”?** Free to spend is about the period on the dashboard: what is left of its income. The forecast is about the balance in your accounts, months ahead.
