# Build plan

**Status on 26 December 2026:** base setup and stage 1, step 1 are built. Next is step 2, statement import. Update this file as steps are completed.

Build in this order. Stage 1 is the first version for daily use.

## Stage 1: know where the money went

1. **Done.** Sign-in, roles, bank accounts and the starter categories.
2. Statement import end to end, including ledger entries: SBI first, then IndusInd Bank and Airtel Payments Bank.
3. Merchants, categories and rules.
4. Dashboard with movable blocks, and transaction search.
5. Recurring payments, free to spend and the money story.
6. Admin screen: users, counts and import health. No money data.

## Stage 2: trust the numbers

1. Reconciliation, month close and accountant view.
2. Budgets, tags, splits and net worth.
3. Saved reports, money-flow chart and CSV export.
4. On-screen layouts for more banks.
5. Admin access with the user's permission, its log, and all-user totals.

## Stage 3: plan ahead

1. Goals, loan planner and forecast.
2. Alerts and question templates.
3. Family sharing, more currencies and GST tagging.

The riskiest part is reading the PDFs, since every bank lays them out differently. That is why one real bank comes second, before any charts.

## First step (done)

Set up `backend/` (Laravel 13) and `frontend/` (React, TypeScript, Vite, Tailwind) on `main`. Then, on `feature/<feature-name>` branches, build stage 1, step 1: sign-in, the two roles, bank accounts and the starter categories, together with `ApiResponseTrait` and the error handling in `bootstrap/app.php`.

Utkarsh creates the MySQL database, named `expense_tracker`. The connection details go in the `backend/.env` that Laravel creates, which is never committed. `qpdf` must be installed before step 2.

Add Laravel Boost (`laravel/boost`) to `backend/` as a development-only package during the base setup, with its MCP server registered at the project root. It is a coding tool, not part of the app. Its database and log tools can show stored data to the coding assistant, so keep only made-up data in the database it connects to.

## Still to choose while building

Recommend one, with the reason, and ask Utkarsh before depending on it.

| Choice | Options so far |
| --- | --- |
| Chart library | Recharts or ECharts; compare them on reaching the dashboard |
| SBI transaction date | Value Date for now, with Post Date saved too; confirm on real statements |

The frontend uses TanStack Query and React Router.

## Left for later from step 1

- Password reset and email checks need a mail service. None is set up.
- The opening balance is saved on the bank account. Step 2 adds the journal tables, and must post it to “Opening balances”.
- `upi_ids` is added in step 2, where it is first used.
- Merging categories comes with step 3. Deleting a category or bank account must be refused once ledger entries use it.

## Out of scope for now

- **Future scope:** live bank connections, cancelling or negotiating bills, credit scores.
- **On hold until Utkarsh says otherwise:** any LLM or outside AI service. Question search uses fixed templates.
- A phone layout comes later. Desktop first.
