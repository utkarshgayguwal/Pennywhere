# Build plan

**Status on 27 December 2026:** base setup, stage 1 step 1, SBI and Airtel import from step 2, and steps 3 to 6 are built. All three banks work on real statements, and your own UPI IDs can be saved, so stage 1 is complete. From stage 2, closing a month, the accountant view, marking transfers between own accounts and entries added by hand are built, and so are grouped matches, so its step 1 is complete. From its step 2, budgets, splits, tags and net worth are built, so it is complete. Its step 3, reports, and step 5, admin access, are built too, so stage 2 is complete. From stage 3, savings goals, the loan planner and the forecast are built, so its step 1 is complete. From its step 2, alerts are built. Money lent and borrowed, with who owes what, is built too. Question templates were tried and taken out again: asking questions waits until AI is added. More currencies and GST tagging are moved to future scope. Family sharing is moved to future scope too, so stage 3 is complete. Update this file as steps are completed.

## To-do list

Everything that is done and everything that is left, in the order to build it. Tick an item when it is done and never remove it; the sections below have the details.

**Stage 1**

- [x] Sign-in, roles, bank accounts and starter categories
- [x] Statement import for SBI, Airtel Payments Bank and IndusInd Bank
- [x] Automatic categories, keyword rules, shops and people
- [x] Dashboard with movable blocks
- [x] Transaction search
- [x] Recurring payments, free to spend and the money story
- [x] Admin screen: users, counts and import health
- [x] Saving your own UPI IDs, so that a payment to one is a transfer (29 December 2026)

**Stage 2**

- [x] Month close, with the balance check against the bank
- [x] Ledger screen
- [x] Transfers between own accounts
- [x] Entries added by hand, and matching one with a bank row
- [x] Budgets
- [x] Split payments
- [x] Tags
- [x] Net worth
- [x] Money-flow chart
- [x] Categories month by month
- [x] Saved reports and lists
- [x] CSV export
- [x] Admin access with the user's permission, its log, and all-user totals
- [x] Matching several entries added by hand with one bank row

**Stage 3**

- [x] Savings goals
- [x] Loan planner
- [x] Forecast
- [x] Alerts

**Future scope**

- [ ] Family sharing: people with their own accounts see and plan shared household costs together (**on hold**, Utkarsh, 27 December 2026). It makes sense once the app is online
- [x] Asking questions about totals from an AI app of your own, such as Claude Code, over MCP (28 December 2026)
- [x] More questions for that AI app: months and averages, net worth, goals, loans, forecast, tags and how complete the records are (28 December 2026)
- [ ] Asking questions in plain words inside the app, together with AI (**on hold** until AI is added)
- [ ] More banks, including on-screen layouts: marking the columns of a new bank's statement on screen, so that it needs no code. SBI, IndusInd and Airtel are enough for now (Utkarsh, 27 December 2026)
- [ ] More currencies: payments and accounts in another currency, with the rate saved and totals in ₹ (**on hold**, Utkarsh, 27 December 2026). A statement in ₹ already covers paying abroad with an Indian card
- [ ] GST tagging: the tax part of a payment, typed from the bill, with a monthly report (**on hold**, Utkarsh, 27 December 2026). Mostly useful for someone registered for GST

**On hold until Utkarsh says so**

- [ ] Any AI inside the app

**Small ideas, not planned yet**

- [x] Password reset and email checks
- [ ] Marking a transfer in the import preview
- [ ] Rules that look at the amount
- [ ] Several dashboards
- [x] A net worth block on the dashboard
- [ ] Ctrl+K search, undo for a bulk change, years from April to March
- [x] Saving a transaction list with dates that move along, such as “this month”
- [ ] Carrying unspent budget over to the next month
- [x] Loans to friends, with who owes what
- [x] Suspending a user from the admin screen
- [x] A layout for phones and tablets, with all screens
- [x] A desktop app for Ubuntu (1 January 2027)

## The stages

Build in this order. Stage 1 is the first version for daily use.

## Stage 1: know where the money went

1. **Done.** Sign-in, roles, bank accounts and the starter categories.
2. **Done.** Statement import end to end, including ledger entries, for SBI, Airtel Payments Bank and IndusInd Bank.
3. **Done.** Merchants, categories and rules.
4. **Done.** Dashboard with movable blocks, and transaction search.
5. **Done.** Recurring payments, free to spend and the money story.
6. **Done.** Admin screen: users, counts and import health. No money data.

## Stage 2: trust the numbers

1. Reconciliation, month close and accountant view.
   - **Done.** Balance check against the bank, closing and reopening a month, and the list of later changes.
   - **Done.** Accountant view: the Ledger screen with a trial balance and the entries of each account.
   - **Done.** Marking a payment as a transfer to another own account, before or after that bank's statement is imported.
   - **Done.** Entries added by hand, such as cash spending, and matching one entry with one bank row.
   - **Done.** Matching several entries added by hand with one bank row (a grouped match).
2. Tags, splits, net worth and budgets.
   - **Done.** Budgets: a monthly or yearly limit per category, with a dashboard block.
   - **Done.** Splits: one payment divided between categories.
   - **Done.** Tags: own labels on payments, and what each cost altogether.
   - **Done.** Net worth: what you own less what you owe, month by month, with typed values for investments and loans.
3. **Done.** Saved reports, money-flow chart, categories month by month and CSV export.
4. **Moved to future scope.** On-screen layouts for more banks.
5. **Done.** Admin access with the user's permission, its log, and all-user totals.

## Stage 3: plan ahead

1. **Done.** Goals, loan planner and forecast.
   - **Done.** Goals: what you save for, how far you are and whether you are on track.
   - **Done.** Loan planner: when a loan ends, what it still costs, and what paying extra saves.
   - **Done.** Forecast: what the bank accounts will probably hold, month by month, with planned amounts.
2. **Done.** Alerts.
   - **Done.** Alerts: eight kinds, each with its own limit and switch, shown in the app.
   - **Moved to future scope.** Asking questions in plain words, until AI is added. A version with fixed patterns is kept on the branch `feature/questions` and is not part of the app.
3. **Moved to future scope.** Family sharing.
   - **Moved to future scope.** More currencies and GST tagging.

The riskiest part is reading the PDFs, since every bank lays them out differently. That is why one real bank comes second, before any charts.

## First step (done)

Set up `backend/` (Laravel 13) and `frontend/` (React, TypeScript, Vite, Tailwind) on `main`. Then, on `feature/<feature-name>` branches, build stage 1, step 1: sign-in, the two roles, bank accounts and the starter categories, together with `ApiResponseTrait` and the error handling in `bootstrap/app.php`.

Utkarsh creates the MySQL database, named `expense_tracker`. The connection details go in the `backend/.env` that Laravel creates, which is never committed. `qpdf` must be installed before step 2.

Add Laravel Boost (`laravel/boost`) to `backend/` as a development-only package during the base setup, with its MCP server registered at the project root. It is a coding tool, not part of the app. Its database and log tools can show stored data to the coding assistant, so keep only made-up data in the database it connects to.

## Still to choose while building

Recommend one, with the reason, and ask Utkarsh before depending on it.

| Choice | Options so far |
| --- | --- |
| SBI transaction date | Value Date for now, with Post Date saved too; confirm on real statements |

The frontend uses TanStack Query and React Router.

## Left for later from step 1

- Password reset and email checks need a mail service. **Done** (28 December 2026), sent through Utkarsh's Gmail. Changing the email address in the app is not built.
- Transfers are paired by UPI number once both banks' statements are imported, or found by your own UPI IDs before that. Any other transfer, such as NEFT, is marked by hand on the transactions screen. It can't be marked in the import preview yet.

## Left for later from step 3

- Rules look at the description only. Conditions on the amount, such as “above ₹500”, are not built.
- Changing a rule, shop or person updates statements waiting for review, never the ledger. Older transactions are changed on the transactions screen, one at a time or many together.

## Left for later from step 4

- One dashboard per user. Several dashboards, and blocks built from a chosen measure, grouping and chart type, come with saved reports in stage 2.
- Ctrl+K search, undo for a bulk change, and years from April to March.

## Left for later from step 5

- A recurring payment is recognised by its shop or person, so one without a name, such as a cash withdrawal, can't be marked.
- Alerts by email. They are shown only in the app, because no mail service is set up.
- **Done.** Money lent to a friend as a real loan, with a balance of who owes what. “Friends” still covers shared costs that need no balance.

## Left for later from step 6

- **Done.** Suspending a user from the admin screen.
- Totals over all users come with permission-based access in stage 2.

## Docker and automatic checks

- **Done.** Docker for daily work, and the images for a server.
- **Done.** Checks on GitHub for every change: lint, tests, build, a security scan, and images in a registry.
- **Done.** Releases: blue-green with 10% of the visitors first, going back automatically, and a rehearsal. Set aside on the branch `feature/cicd` until the app needs a server.
- **On hold.** A server on AWS for one day of testing, with staging and production, and made-up data only. Built on the same branch, never run on real AWS.
- The whole plan, and how to continue: [Docker, CI and CD](docker-and-ci-cd.md).

## Out of scope for now

- **Future scope:** more banks and on-screen layouts for them, live bank connections, cancelling or negotiating bills, credit scores, asking questions in plain words (with AI), more currencies, GST tagging, family sharing.
- **On hold until Utkarsh says otherwise:** any AI inside the app.
- **Done.** Totals for an AI app that the user connects, over MCP.
- **Done.** Signing in with a passkey.
- **Done.** A landing page for visitors, with motion and two parts to try.
- **Done.** Choosing its final look: the minimal page, where one set of pieces changes shape as you scroll.
- **Before opening the app to the public:** price, hosting, privacy policy, terms, a contact address and account deletion. The preview picture for shared links needs the final address.
- **Done.** A layout for phones and tablets. An app from an app store is not planned.
