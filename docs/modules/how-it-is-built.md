# How it is built

**In one sentence:** a React page asks a Laravel server for data, and the server does all the checking and adding up.

## From a click to the answer

You change the category of a payment to *Groceries*:

| Step | Where | What it does |
| --- | --- | --- |
| 1 | `frontend/src/features/transactions/` | Sends `PATCH /api/transactions/12` |
| 2 | `backend/routes/api.php` | Finds the code for this address and checks that you are signed in |
| 3 | `Policies/` | Checks that payment 12 is yours |
| 4 | `Http/Requests/` | Checks what you sent: is it one of your categories? |
| 5 | `Http/Controllers/Api/` | Passes it on. It holds no rules of its own |
| 6 | `Services/` | Does the work: asks the month lock, changes the entry, remembers the shop |
| 7 | `Http/Resources/` | Shapes the answer, and leaves out what you shouldn't get |
| 8 | the page again | Loads everything that depends on it: list, dashboard, budgets, ledger |

Each kind of code has its own folder, and inside it files are grouped by topic. To follow one module, look for the same word in each folder, such as `Imports` or `Transactions`.

## The parts

| Part | Used for |
| --- | --- |
| Laravel, PHP | The server and all rules |
| MySQL | Storage |
| React, TypeScript, Vite, Tailwind | The pages |
| TanStack Query | Loading data and loading it again after a change |
| Recharts | The charts |
| `qpdf`, `pdftotext` | Opening statements |
| Queue worker | Reading statements in the background |

`php artisan dev` starts the server and the worker. `npm run dev` starts the pages. The [README](../../README.md) has all commands.

## Things that hold everywhere

- **One shape for every answer:** `success`, `message`, `data`, `errors`, and `meta` for lists. The page can treat all answers and errors alike.
- **Money is never an ordinary computer number.** It is `DECIMAL(15,2)` in MySQL, `BigDecimal` in PHP, and text such as `"450.00"` on its way to the page. Only the length of a chart's bar uses a number.
- **All or nothing.** A change that touches several rows runs as one database step. If any part fails, nothing is saved.
- **Dates** are dd/mm/yyyy in date fields and in the lists of transactions, whatever the language of the browser. Sentences and headings write them out, such as 27 Dec 2026.
- **Light and dark** follow your computer at first. After you use the switch at the bottom of the menu, your account remembers it. All colours are in `frontend/src/index.css`.
- **Every screen fits a phone, a tablet and a laptop.** For example, the transactions table has five columns on a laptop. On a phone each payment is a small block: date and amount on top, then the description and the category.
  - Below 1024 pixels wide, the menu at the side becomes a bar at the bottom. Its links are in `frontend/src/components/screens.ts`.
  - Below 768 pixels, tables with the class `list-table` turn into lists. A cell needs `data-label` with its column name, or `data-place`. The rules are in `frontend/src/index.css`.
  - Reports with a column for each month keep their columns and scroll sideways inside the page.
  - Buttons and fields get taller on a touch screen, whatever its size.
- **Lists to choose from** open beside their field and never under the mouse, so that one click can't pick something by accident. This needs a recent Chrome; other browsers may show their own list.

## How it is tested

- Backend tests in `backend/tests/` run against a separate database, `expense_tracker_test`, with made-up statements only.
- Frontend tests sit beside the code as `*.test.ts`.
- Real statements are never committed or copied into tests.

## Questions you may be asked

**Why add up on the server and not in the page?** The browser would need all your transactions for it, and JavaScript numbers can't hold every amount exactly. The server also has to check everything anyway.

For the folders and the reasons behind them, see [architecture](../architecture.md).
