# Recurring payments

**In one sentence:** the app notices payments that come back, asks you about them, and tells you what leaves every month and what is due next.

## Example

Netflix takes ₹499 on 3 January, 3 February and 3 March. The app asks “Do these repeat?”. After you say yes, it expects the next one on 3 April and counts ₹499 in your fixed monthly outflow.

## How it finds them

1. It looks each time you add a statement to the ledger.
2. It takes payments to the **same shop or person** and measures the days between them: about 7, 28, 30, 84, 90, 180 or 365.
3. The amounts must be close: one at most half as much again as the other. If they are not, it looks at equal amounts only, because one company can take two SIPs.
4. It needs enough payments to be fair: usually **three**, **two** for things that normally repeat, such as SIPs and bills, and **four** for weekly ones.
5. It asks you. A suggestion counts in no total until you say yes.

You can also mark a payment yourself on the Transactions screen, after seeing it once.

## What it works out

- **Next date and amount** come from the last payment, so they never go out of date.
- **Cost in an average month** makes different payments comparable. ₹1,499 a year counts as ₹124.92. A ₹299 recharge every 28 days counts as ₹324.81, because it is paid about 13 times a year.
- **A price rise** is shown when the last payment was higher than the one before. Bills are left out, since they always vary.
- **A missed payment** is reported only when a statement reaches past its due date. Until then the app can't know, because statements arrive late.

## Rules worth knowing

- Investments and loan payments can be recurring too. Transfers and cash withdrawals can't.
- A payment needs a recognised shop or person. Otherwise the next one couldn't be recognised.
- “No” is remembered, so the app doesn't ask again. “Stopped” keeps the history and ends the total. Both can be undone with “It repeats”.
- The [Forecast](forecast.md) uses the due dates and amounts of the payments you said yes to.
- A payment that is due soon, got dearer or is missing also shows under [Alerts](alerts.md).

## Where it is in the code

| Part | File |
| --- | --- |
| Finding a pattern | `backend/app/Services/Recurring/RecurringDetector.php` |
| Suggesting, adding new payments | `backend/app/Services/Recurring/RecurringService.php` |
| Due dates and calendar | `backend/app/Services/Recurring/RecurringSchedule.php` |
| Days between payments | `backend/app/Enums/Frequency.php` |
| Screen | `frontend/src/features/recurring/` |
| Tables | `recurring_items`. Its payments point to it from `bank_transactions` |

## Questions you may be asked

**Why ask instead of deciding?** Two equal payments to a friend a month apart may mean nothing. A wrong guess would make the monthly total wrong.
