# Budgets

**In one sentence:** you set the most you want to spend in a category, and the app shows how much of it is used.

## Example

It is 27 December. Groceries has a limit of ₹3,000 a month, and you spent ₹2,100. The app shows ₹900 left, which is ₹180 a day for the 5 days until the end of the month, today included.

## How it works

1. A budget holds only a limit: the category, the amount, and whether it is for a month or a year.
2. What you spent is always added up from the ledger at that moment. So a changed category or a split shows at once.
3. Once you go over, the bar turns red and says by how much. Nothing is blocked.
4. While you choose a limit, the app shows what you usually spend: the average of up to three months before.

## Rules worth knowing

- **Sub-categories count.** A budget on Food includes Groceries. Groceries can have a limit of its own as well, and the overall total counts that money once.
- **Refunds are taken off.** Transfers and investments don't count.
- **A new limit counts from the month on screen.** Earlier months keep the limit they had, so last month can't suddenly look better.
- **Yearly budgets** count from 1 January to the end of the month on screen, and stay out of the monthly total.
- **Unspent money is not carried over** to the next month.
- “Remove budget” also counts from the month on screen. Earlier months keep theirs.
- When two categories are merged, the limit moves along, unless the other one has its own.

## Where it is in the code

| Part | File |
| --- | --- |
| Everything about limits | `backend/app/Services/Budgets/BudgetService.php` |
| Dashboard block | `backend/app/Widgets/BudgetsWidget.php` |
| Screen | `frontend/src/features/budgets/` |
| Table | `budgets`. A change adds a row with the month it starts. A row without an amount means that the budget stopped |

## Questions you may be asked

**Why not store “spent” in the budget?** It would have to be corrected after every import, split or changed category, and one missed case would make it wrong. Adding it up each time can't go out of step.
