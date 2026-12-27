# Pennywhere

Know where every penny went. Pennywhere is a web app for laptops, tablets and phones that turns bank statement PDFs into a real ledger. It answers three questions:

- Where did my money go?
- What leaves every month regardless?
- Do my records agree with the bank?

It never asks for a bank login, and it doesn't keep the PDF. It reads statements from **State Bank of India**, **IndusInd Bank** and **Airtel Payments Bank**.

## What it does

| Area | Features |
| --- | --- |
| Statements | Import a PDF, find missing rows by checking every balance, suggest a category for each payment |
| Payments | Search, tags, split payments, transfers between own accounts, entries added by hand |
| Every month | Dashboard, recurring payments, budgets, reports, CSV files |
| Planning | Savings goals, loan planner, forecast, net worth, alerts, who owes what |
| Records | Ledger with a trial balance, matching with the bank, closing a month |
| Access | Password or passkey, and an admin who sees a user's money only while that user allows it |

The [module guides](docs/modules/README.md) explain each part in plain words, with examples.

## Run it

### What you need

- PHP 8.3 or newer, and Composer
- MySQL 8
- Node 22.12 or newer (24 also works), and npm
- `qpdf` and `pdftotext`, which read the statements. On Ubuntu: `sudo apt install qpdf poppler-utils`

### First time

Create two empty MySQL databases. The second one is only for the tests.

```sql
CREATE DATABASE expense_tracker;
CREATE DATABASE expense_tracker_test;
```

Then set up both parts, starting each block in the project folder:

```sh
cd backend
composer install
cp .env.example .env          # then fill in the DB_ values
php artisan key:generate
php artisan migrate --seed    # also adds the roles and banks
php artisan app:create-admin  # optional: makes an admin
```

```sh
cd frontend
npm install
```

### Every time

Start each part in its own terminal:

```sh
cd backend && php artisan dev   # the API on port 8000, and the worker that reads statements
cd frontend && npm run dev      # the website on port 5173
```

Open **http://localhost:5173**. Visitors see the landing page there, and signed-in users see their dashboard.

After getting newer code, run `composer install` and `php artisan migrate` in `backend/`, and `npm install` in `frontend/`.

### Good to know

- **Keep `APP_KEY` the same** once there is data. Saved account numbers are encrypted with it and can't be read with another key.
- **Large statements:** the app accepts PDFs up to 10 MB, but PHP often stops at 2 MB. Raise `upload_max_filesize` and `post_max_size` in `php.ini`.
- **A statement that stays unread** usually means that the worker isn't running. `php artisan dev` starts it.
- **Passkeys** only work on the address in `FRONTEND_URL`. On your own computer, open `localhost`, not `127.0.0.1`. Any other address needs https.

## Check it

The backend tests wipe `expense_tracker_test` on each run. They don't touch `expense_tracker`.

```sh
cd backend && php artisan test && vendor/bin/pint --test
```

```sh
cd frontend && npm run typecheck && npm run lint && npm test && npm run build
```

## How it is built

| Folder | What is in it |
| --- | --- |
| `backend/` | REST API: Laravel 13, MySQL, Sanctum, queued jobs |
| `frontend/` | Website: React, TypeScript, Vite, Tailwind, Recharts |
| `docs/` | Plans, rules and guides |

Amounts are exact decimals, never floats, and every ledger entry has equal debits and credits.

## Read more

| Topic | File |
| --- | --- |
| How each part works | [docs/modules/](docs/modules/README.md) |
| What is done, and what comes next | [docs/build-plan.md](docs/build-plan.md) |
| Features and screens | [docs/product.md](docs/product.md) |
| Code structure and API replies | [docs/architecture.md](docs/architecture.md) |
| Tables and data rules | [docs/database.md](docs/database.md) |
| Statement layouts, and the parser of each bank | [docs/bank-statements.md](docs/bank-statements.md) |
| Ledger, matching and closing a month | [docs/ledger-and-reconciliation.md](docs/ledger-and-reconciliation.md) |
| Privacy and admin access | [docs/access-and-privacy.md](docs/access-and-privacy.md) |
| Why things are the way they are | [docs/decisions.md](docs/decisions.md) |
