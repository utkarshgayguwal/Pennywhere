# Product: what the app does

In this file "you" means the person using the app.

**Pennywhere** (*penny* + *anywhere*) is a web app for laptops, tablets and phones that turns bank statement PDFs into a real ledger. It answers three questions: where did my money go, what leaves every month regardless, and do my books agree with the bank.

Reading statement PDFs is no longer unusual in India. Six things together set this app apart:

- **Two views of the same data.** Simple view says “Food” and “Spent”. Accountant view shows the same records as debits, credits and a trial balance.
- **Every number can be traced.** Click any total to see its transactions, then the statement page each one came from.
- **Free to spend.** Income this month, minus what you’ve spent, invested, paid on loans or lent to people, minus fixed payments still due.
- **A money story.** A few plain sentences explain a month or six months, such as which category grew most. Fixed rules write them, not AI.
- **Teach it a new bank on screen.** You mark which column is the date, amount and description, and the app remembers.
- **A guided month close.** Import, review, reconcile, lock.

Four design choices matter most:

- **A category is a ledger account.** You see “Food”; an accountant sees an expense account. One table serves both, so they can never disagree.
- **Bank lines and ledger entries are stored separately.** The bank’s version is never edited, which is what makes reconciliation possible.
- **A transfer between your own accounts is one entry, not two.** It never counts as spending. The same goes for buying mutual funds or stocks.
- **Everything you might want to change is data.** Categories, rules, banks, budgets and accounts live in tables.

## How a statement becomes data

1. Upload the statement. The PDF password is used once and never saved.
2. Read and check. Opening balance + money in - money out must equal the closing balance.
3. Skip duplicates. Overlapping statements are safe to import.
4. Find the category: your merchant rule, keyword rule, past choice, or Uncategorized.
5. Match an entry you already have, or create a new one.
6. After you confirm the preview, post to the ledger. Every amount has a place it left and a place it went.

The ledger then feeds the dashboard, the fixed monthly outflow, and reconcile and close.

You see a preview after step 5 and nothing reaches the ledger until you confirm it.

## Choosing a category

The first layer that gives an answer wins, and the transaction remembers which layer decided.

1. A matching payment: a refund takes the category of the original, and a transfer between your accounts is not spending.
2. The category remembered for that shop or person.
3. A keyword rule, in the order you set. A new account starts with rules for well-known brands and bank phrases.
4. Uncategorized, shown on the dashboard as “needs review”.

Money coming in is never filed under a spending category by itself, and money going out never under income.

Money moved to another own bank account has no category. The app finds it by itself when both statements show the same UPI number, or when the payment went to a UPI ID that you saved under Bank accounts. For NEFT, IMPS or a bank whose statement isn't imported, choose “Transfer with my other account…” in the category list on the transactions screen. “Not a transfer” undoes it, and the payment is uncategorized again. The category filter has “Transfers”, which lists them all.

When you categorize a payment to a shop, the same merchant gets that category from then on, including its other rows in the same preview. You see a preview before older transactions change. For a UPI payment to a person, the app asks first, because one friend can receive both rent and a dinner share.

## Entries added by hand

“Add entry” on the transactions screen records a payment that no statement shows, such as ₹200 in cash for vegetables. It is paid from cash, a wallet, a card, a loan or a bank account, and counts at once.

A bank payment can be added before its statement arrives. Later the app shows the statement's row that looks the same and asks whether it is one payment. Until the user says so, both count.

## Asking questions

The user can connect an AI app of their own, such as Claude Code, and ask it about totals. See `docs/modules/ai-apps.md`.

Asking in plain words inside the app, such as “food spending in March”, is on hold until AI is added. The filters on the transactions screen answer the same questions.

Reconciling and the ledger are explained in `docs/ledger-and-reconciliation.md`.

## Screens

| Screen | What it answers |
| --- | --- |
| Dashboard | Spent, earned, invested and free to spend, for a month, quarter, 6 months, year or custom range |
| Import | Upload, preview, balance check, duplicates skipped. Future scope: a layout for a new bank |
| Transactions | Bank rows and entries added by hand together. Search, filter, add an entry, change category, mark a transfer between own accounts, split, tag, apply to the same merchant |
| Recurring | One fixed monthly total, a list by type, a calendar of what is due, price rises flagged |
| Budgets | A limit for a category, each month or each year: what is used, what is left, and how much a day until the end of the month |
| Tags | What one thing, such as a trip, cost over all categories |
| Net worth | What you own less what you owe, today and month by month |
| Month close | Does each account agree with the bank, what to check first, close and reopen, later changes |
| Reconcile | Bank lines on the left, your records on the right, difference on top |
| Goals | What you save for: how much you have, how much to save each month, and whether you are on track |
| Loans | When each loan ends, what it still costs, and what paying extra saves |
| Who owes what | Money lent and borrowed, with a balance for each person |
| Forecast | What the bank accounts will probably hold in the coming 3, 6 or 12 months, with amounts you plan |
| Alerts | What needs attention now: low balance, payments due, budgets, large payments and more |
| Reports | Money flow, categories month by month, saved reports and lists, CSV files. Budget against actual is on the Budgets screen |
| Ledger | Accountant view: trial balance on any day, and each account’s entries with a running balance, linked to the statement |
| Settings | Accounts, categories, rules, alerts, features, periods |
| Privacy | Requests of admins to see your money, your answers, and each time they looked |
| Admin | Users, counts, import health, access requests, spending of all users together |

## What can be changed without code

### Dashboard layout

- **Left side panel:** Dashboard, Alerts, Import, Transactions, Recurring, Budgets, Goals, Loans, Who owes what, Forecast, Tags, Net worth, Reports, Ledger, Month close and the settings, in groups. The light/dark toggle sits at its **bottom**. It remembers each user's choice and follows the computer's setting on first open.
- **Phones and tablets:** a bar at the bottom has Dashboard, Transactions, Import, Alerts and Menu, which opens all screens. Blocks stand below each other on a phone.
- **Top bar:** Month | Quarter | 6 months | Year | Custom, with arrows to go earlier or later. “Edit layout” moves, resizes, adds and removes blocks.

The starter dashboard has ten blocks. Each can be moved, resized or removed.

| Block | Shows |
| --- | --- |
| Spent | Total less refunds, compared with the last period |
| Earned | All income |
| Invested | Funds and stocks |
| Free to spend | Income, less spent, invested, paid on loans and lent to people, less recurring payments still due |
| Income and spending by month | Bar chart; click a month to open it |
| Spending by category | Ring chart of the five largest, beside a list of all; click one for its sub-categories |
| Fixed monthly outflow | SIPs, EMIs, recharges, subscriptions, and what is due next |
| Needs review | Uncategorized total and suggested matches |
| Budgets | The five limits closest to being used up |
| Goals | The five goals that end soonest, as of today |
| Net worth | What you own less what you owe today, and the last 12 months as a line |
| Loans | What is still owed today, and when each loan ends |
| Who owes what | The five largest amounts between you and other people, as of today |
| Forecast | What the bank accounts will probably hold in the next 3 months |
| Alerts | The first five alerts that are not read |
| Money story | What changed, in a few plain sentences |

Later you can keep several dashboards, such as “My month” and “Accountant”, and each remembers its own blocks and date range. Most new blocks need no new screen: pick a measure, a grouping, filters and a chart type.

| You can change | How |
| --- | --- |
| Categories | Add, rename, nest, recolour, merge or archive |
| Shops and people | Name them, set their category, merge two entries for the same one |
| Rules | Build “if description contains X, then category Z”, preview the result first, and choose which rule is tried first. Later: “and amount is above Y” |
| Dashboards and reports | Drag, resize, add blocks, save any filter as a view |
| Banks (future scope) | Mark the columns of a new statement once and save the layout |
| Features | Switch budgets, goals, tags or the ledger off if you don’t use them |
| Periods | Calendar quarters or an April to March year |
| Alerts | Switch each kind on or off, and choose its limit |
| Display | Light or dark mode from a toggle at the bottom left of the side panel, remembered for each user. Table columns and number format in Settings. Dates are always dd/mm/yyyy, also in date fields, whatever the browser's language |

A saved layout works for statements with a clear table. A bank with an unusual PDF still needs its own parser.

### Built for a large screen

- Filters, table and transaction details sit side by side, so you never lose your place.
- Uncategorized items can be cleared with the keyboard: arrow keys to move, a letter to pick a category.
- Many transactions can be selected and changed at once, with undo.
- Ctrl+K opens search from anywhere.

Phones and tablets have the same screens and can do everything. On a phone, table rows become small lists and the filters fold away.
