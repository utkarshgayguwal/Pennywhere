# Alerts

**In one sentence:** the app tells you what needs your attention now, and you choose what counts.

## Example

You set ₹1,000 a month for eating out. After you import a statement, the menu shows **Alerts 1**, and the screen says: “You have used 85% of your Food › Eating out budget of ₹1,000.00 for Jun 2026.” You press “Mark as read”. If you later spend more than ₹1,000, you are told once more.

## What it can tell you

| Alert | When | You choose |
| --- | --- | --- |
| Low balance | The [forecast](forecast.md) falls below an amount at the end of this month or one of the next 3 | The amount (₹1,000) |
| Payment due | A [recurring payment](recurring.md) comes up soon | How many days before (3) |
| Budget | A part of a [budget](budgets.md) is used, and again when you are over it | The part (80%) |
| Large payment | One payment of the last 60 days is large, so you can check that it was yours | The amount (₹10,000) |
| Price rise | A recurring payment cost more than the last time | |
| Missed payment | A statement reaches past a due date, but the payment is not in it | |
| Goal behind | You save too little for a [goal](goals.md), or its date has passed | |
| Old statement | The newest payment of a bank account is long ago, so your numbers are behind | How many days (40) |

The values in brackets are what you start with. Each alert can be switched off.

## How it works

1. Each time you open the app or change something, it checks everything again.
2. What is true now is shown. Nothing is stored, so an alert goes away by itself, for example after you correct a wrong category.
3. Only what you have read is remembered. A read alert moves to “Read, but still true”.

## Rules worth knowing

- **Alerts are only in the app.** There is no email or phone message, so you see them when you open it. A “payment due” alert can therefore come too late if you look only once a month.
- The app knows only what your statements show. A large payment of today appears after you import the statement that has it.
- The budget of the newest month in your records is checked too, because its statement often comes after the month is over. Records older than 2 months are left out.
- A large payment is left out when it went to your own bank account, or is a recurring payment you know.
- A goal that is behind is told once a month.
- The dashboard has an Alerts block with the first five that you have not read. It is always about now, whatever period you choose there.

## Where it is in the code

| Part | File |
| --- | --- |
| The kinds, their starting limits and what is allowed | `backend/app/Enums/AlertType.php` |
| One class for each kind | `backend/app/Services/Alerts/Checks/` |
| Putting them together, reading and rules | `backend/app/Services/Alerts/AlertService.php` |
| Screen and its words | `frontend/src/features/alerts/` |
| Dashboard block | `backend/app/Widgets/AlertsWidget.php` and `frontend/src/widgets/AlertsWidget.tsx` |
| Tables | `alert_rules` (what you changed) and `read_alerts` (what you have read) |

## Questions you may be asked

**How would you add a kind of alert?** One class that finds it, a line in the list of kinds, and its words on the screen.

**Why not store each alert?** Statements come late and categories get corrected. A stored message would soon say something that is no longer true.
