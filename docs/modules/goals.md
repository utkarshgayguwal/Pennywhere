# Goals

**In one sentence:** what you are saving for, how far you are, and whether you get there in time.

## Example

On 27 December 2026 you want ₹60,000 for a laptop by 30 June 2027, and you keep the money in a mutual fund that holds ₹20,000.

| | |
| --- | --- |
| Left | ₹40,000 |
| Months until then | 6 |
| Needed each month | ₹6,666.67 |
| Really added lately | ₹4,000 a month |
| Shown | **Behind**. At that pace you get there in October 2027 |

A goal is only a plan. It moves no money, and it changes no payment, budget or ledger entry.

## How much is saved so far

You choose one of two ways for each goal:

- **Everything in it.** The goal follows the account by itself. Good for a fund or an account that you use only for saving.
- **Only what I set aside.** You say how much of the account belongs to the goal, with “Set aside”. Good for an account that you also pay from.

Both ways can share one account, so the same money is never counted twice:

*Your savings account holds ₹30,000. You set ₹10,000 aside for a trip. The laptop goal counts “everything in it”, so it has the other ₹20,000.*

## On track or behind

- **Needed each month** is what is left, divided by the months until the date. Months are counted by the calendar: from any day in December to any day in June there are 6. In the last month, everything that is left is needed.
- **Added lately** is how much more the goal has than 3 months ago, divided by 3. A younger goal looks back 2 months or 1. Before that there is nothing to compare, so no word is shown.
- **On track** means that you added at least as much as is needed. Otherwise it says **Behind**.
- **Date has passed** means that the day is over and the amount is not reached.
- A goal without a date shows only your pace and when you get there.

## Rules worth knowing

- The dashboard has a Goals block with the five goals that end soonest, and reached ones last. It is always as of today, whatever period you choose there.
- What an account holds comes from [net worth](net-worth.md). So a value you type for your fund counts here too, and a rise in its price counts as added.
- Only one goal for each account can count everything in it.
- What you set aside stays the same when you spend from the account. If your goals have more set aside than there is, the screen says so.
- You can take money out of a goal again, but never more than it has.
- The amount you start with is not counted as added lately, because you did not save it in that month.
- Money can be kept in a bank account, cash, a wallet or an investment. A loan or a credit card can't hold savings.
- An account with a goal can't be deleted. When you merge two investment categories, the goals move along.

## Where it is in the code

| Part | File |
| --- | --- |
| Progress, pace and setting aside | `backend/app/Services/Goals/GoalService.php` |
| What each account held on a day | `assetsOn()` in `backend/app/Services/NetWorth/NetWorthService.php` |
| Screen and dialogs | `frontend/src/features/goals/` |
| Dashboard block | `backend/app/Widgets/GoalsWidget.php` and `frontend/src/widgets/GoalsWidget.tsx` |
| Tables | `goals` (the plan) and `goal_savings` (what was set aside, by day) |

## Questions you may be asked

**Does “Set aside” move money at my bank?** No. It is a note in the app. The money stays where it is.

**Why does my goal say ₹0.00 although I have money?** It counts only what you set aside, and you have not done that yet. Or other goals have set aside everything in that account.

**How is this different from a budget?** A budget is the most you want to spend. A goal is what you want to have.
