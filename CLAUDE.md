# Pennywhere

Pennywhere is a web app for laptops, tablets and phones that turns bank statement PDFs into a real ledger. It answers: where did my money go, what leaves every month regardless, and do my books agree with the bank.

**Status (29 December 2026):** stage 1 is complete: SBI, Airtel and IndusInd statement import, automatic categories, the screens for rules, shops and people, transaction search, the dashboard, recurring payments, the admin screen, month close, the ledger screen, transfers between own accounts (also by the user's own UPI IDs), entries added by hand, budgets, split payments, tags, net worth, reports, CSV files, several entries matched with one bank row, and admin access with the user's permission are built, so stage 2 is complete. From stage 3, savings goals, the loan planner, the forecast, alerts and who owes what are built. Every screen fits phones, tablets and laptops. Visitors see a landing page, and users can sign in with a passkey, reset a forgotten password and confirm their email. An AI app of their own can ask for totals over MCP. See `docs/build-plan.md` for what comes next and `README.md` to run it.

## Read before working on

| Topic | File |
| --- | --- |
| How each module works today, in plain words | `docs/modules/` (start with its `README.md`) |
| To-do list, what to build next, and what is still to choose | `docs/build-plan.md` |
| Features, screens, dashboard | `docs/product.md` |
| Tables and data rules | `docs/database.md` |
| Folders, API replies, money handling | `docs/architecture.md` |
| SBI, IndusInd and Airtel PDFs, parser classes | `docs/bank-statements.md` |
| Ledger entries, matching, closing a month | `docs/ledger-and-reconciliation.md` |
| Admin access, encryption, privacy | `docs/access-and-privacy.md` |
| What was decided, why, and what was dropped | `docs/decisions.md` |
| Docker, CI, and the release plan that is set aside | `docs/docker-and-ci-cd.md` |
| Landing page: research, plan, and what not to claim | `docs/landing-page/` |
| Similar apps (background only) | `docs/market-research.md` |

If a request conflicts with these files, say so and ask. When a decision changes, update the file in the same piece of work.

**Module guides:** Utkarsh uses `docs/modules/` to explain the app to others after time away. When a module's behaviour, rules, files or tables change, update its guide in the same piece of work, before calling it done. A new module gets its own guide in the same layout, and a row in `docs/modules/README.md`. Keep them in plain words with an example, and check each statement against the code.

## Stack

- `backend/`: Laravel 13 REST API, PHP 8.3+, MySQL, Sanctum, queued jobs, `spatie/laravel-permission`, `brick/math`
- `frontend/`: React, TypeScript, Vite, Tailwind, Recharts

Check current package versions and docs before installing.

## Code rules

- Use Laravel's layers: validation in `Requests`, list filters in `Filters`, reply shape in `Resources`, logic in `Services`, permissions in `Policies`. Controllers stay thin.
- Group files by topic inside each layer, such as `Services/Imports/`. No module package and no folder per module.
- Every API reply goes through `ApiResponseTrait`: `success`, `message`, `data`, `errors`, plus `meta` for lists. Unexpected errors are mapped in `bootstrap/app.php`.
- Each bank gets a class that extends `BaseStatementParser` and changes only what differs.
- Anything a user may want to change (categories, rules, budgets, dashboards) lives in tables, not code.
- Every table holding user data has `user_id`, and every query is limited to its owner (one exception: admin access the user has allowed, see `docs/access-and-privacy.md`).

## Money rules

- `DECIMAL(15,2)` in MySQL and `BigDecimal` in PHP, `HALF_UP` to 2 decimals. Never floats, in PHP or JavaScript.
- Debits equal credits in every journal entry.
- Transfers between own accounts and investments are not spending. Refunds are not income.
- Never edit the bank's own values on an imported row.

## Privacy rules

- Never store bank passwords, UPI PINs or PDF passwords. Never put a PDF password in a log or a queued job.
- Encrypt saved account numbers, the user's own UPI IDs, and queued jobs that carry statement text. Mask account numbers inside bank descriptions; UPI IDs there stay readable for search.
- Never commit real statements, or copy their contents into tests, prompts or logs. Use made-up samples.
- An admin sees one user's money data only while that user allows it. Enforce this in the backend, not only in React.
- No LLM or outside AI service in the app. It is on hold until Utkarsh says otherwise. The one exception is MCP (`backend/app/Mcp/`): an AI app that the user connects may read totals. Its tools only read, and never return a payment, shop, person, account number or UPI ID.

## Git rules

- Base setup goes directly on `main`. For a new feature that needs testing, use a branch named `feature/<feature-name>`. Don't push.
- Make small commits, each with one idea that makes sense alone: one package, one API endpoint (with its tests), one table or one screen. Never bundle several into one commit. Each commit must work and pass its tests.
- Conventional Commits, one line only: `<type>[optional scope]: <description>`. No body unless asked.
- Pick the type by what the change is. Don't default to `feat`:
  - `feat` new functionality only; `fix` bug fix; `docs` documentation only
  - `style` formatting only (visual UI work is `feat` or `fix`); `refactor` no behaviour change; `perf` faster
  - `test` tests only; `build` build system or dependencies; `ci` CI setup; `revert` undo a commit
  - `chore` maintenance or task work, such as wiring, seeders and config. This is the default for "did a task".
- Breaking change: `!` before the colon, or a `BREAKING CHANGE:` footer.
- Never mention Claude, Claude Code or Anthropic in commit messages, trailers (no `Co-Authored-By`), author or committer, branch names, or pull request titles and descriptions. Commits use Utkarsh's own git identity only.

## Working with Utkarsh

- Utkarsh is not from an accounting background. Explain accounting ideas simply, with an example.
- Ask when something is unclear, and say so when you disagree, with the reason.
- When Utkarsh leaves a choice to you, compare the options and pick the best-suited, industry-standard one.
