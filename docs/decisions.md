# Decisions and reasons

What Utkarsh decided or approved up to 26 December 2026. Later decisions win; add new ones here with a date.

## Why this app exists

After a month or six months, Utkarsh can't remember where the money went, and similar apps are paid. The app imports monthly or quarterly bank statement PDFs, sorts transactions into categories, shows fixed monthly outflow, and reconciles with the bank. It is for Utkarsh's own use first, but structured well enough to help staff accountants and general ledger accountants.

## Decided

| Topic | Decision | Reason |
| --- | --- | --- |
| Backend | Laravel 13, PHP 8.3 or newer | Laravel 12's security fixes end on 24 February 2027; 13 is covered until 17 March 2028 |
| Frontend | React, Vite, Tailwind; made for a laptop first, and fits phones and tablets | Utkarsh's choice |
| Menu on a phone or tablet | A bar at the bottom with the four most used screens and “Menu” | The thumb reaches it, and over 20 screens don't fit in a bar |
| Wide tables on a phone | Each row becomes a small list; tables with a column for each month scroll sideways | Every number stays readable, and the page itself never moves sideways |
| Database | MySQL | Utkarsh's choice |
| Code layout | Laravel layers, grouped by topic inside each layer | Utkarsh wants validation, filters, responses and services in their own files, with no module package and no folder per module |
| API replies | `ApiResponseTrait` with a helper per common HTTP code | One consistent shape |
| Money | `DECIMAL(15,2)` with `BigDecimal`, 2 decimals, `HALF_UP` | Floats drift and would not match the bank |
| Users | Several users from the start; roles `admin` and `user` only | Keeps each person's data separate from day one |
| First banks | SBI, IndusInd Bank, Airtel Payments Bank | The banks Utkarsh uses |
| Statement readers | One parent class; each bank's class extends it and changes only what differs | Utkarsh's design; a new bank never touches the others |
| No category found | Goes to a real "Uncategorized" bucket, shown as "needs review" | Totals still add up |
| Categorizing a shop | The same merchant gets that category from then on, and the app learns from it | Less manual work over time |
| Recurring payments | Subscriptions, recharges, SIPs and EMIs in one fixed monthly total | Shows what each month costs even with no new spending |
| Reconciliation | Exact, likely and grouped matches | Utkarsh asked for the best option to be chosen |
| Closing a month | Optional; each user closes and reopens their own months, and later changes are listed | Closest to QuickBooks; the app admin can do neither |
| What stops a month from being closed | Only a difference with the bank, or a month that is not over | Uncategorized rows don't make the totals wrong, so the app mentions them and lets the user decide |
| Accountant view | Its own Ledger screen, not a Simple / Accountant switch for the whole app | A switch would need two versions of every screen; one screen shows the same records and is always one click away |
| Admin access | Profile, counts and all-user totals (10 or more users) always; one user's totals or transactions only with that user's permission for 1, 7 or 30 days | Descriptions contain names and UPI IDs, and totals reveal income |
| Questions in plain words | On hold until AI is added | Fixed patterns were built and tried, and Utkarsh did not like them. The code is kept on the branch `feature/questions` |
| AI apps (28 December 2026) | The user's own AI app can ask for totals over MCP, on the same computer or with a token. Read only, and no payments, shops or people. It does get the names the user gave to categories, goals, loans and tags. Pennywhere itself still contains no AI | Utkarsh's request. The user picks the AI and pays for it, and nothing leaves the app until they connect one |
| A token for an AI app | Laravel Sanctum, 90 days, made with the password. The normal API accepts only the website's cookie | A stolen token then shows totals, and can't change anything |
| Light/dark mode | Toggle at the bottom-left corner of the side panel | Utkarsh's request |
| Sign-in | Sanctum cookies, not API tokens | JavaScript can't read the cookie, so injected code can't steal the login |
| Sign-up | Open to anyone as `user`; first admin made by a terminal command, and keeps the `user` role for their own books | Nobody can become an admin through the website |
| Frontend language | TypeScript | Helps stop money strings being used as numbers |
| PDF reading | `qpdf` to unlock, `pdftotext` to extract | The password can stay out of the process list |
| SBI dates | Save both; use Value Date for now | To be checked on real statements |
| Bank line to ledger link | `journal_entry_id` on `bank_transactions`, not unique | Tracing needs it in stage 1; both sides of an own-account transfer share one entry |
| Category on a bank line | `ledger_account_id` holds only the preview choice | After import the journal entry is the source of truth |
| Private details in descriptions | Mask account numbers; leave UPI IDs readable | Search and rules need the UPI IDs |
| Statement text in the queue | Encrypted jobs | It would otherwise sit readable in the database |
| Admin timing | Users, counts and import health end stage 1; permission-based access is stage 2 | Neither was in the plan; admins see no money data until then |
| Commits | Base setup on `main`; new features that need testing on `feature/<feature-name>`; no pushing | Utkarsh's git rules |
| Uploaded PDFs | Never stored | Nothing uses the file after it is read, so keeping it only adds risk |
| Opening balance | The earliest imported statement sets it | The bank's figure is more reliable than a typed one |
| Statement with a balance break | Can be viewed, not confirmed | The ledger must agree with the bank |
| Waiting previews | One per account at a time | Rows in one preview would look like duplicates in another |
| Moving money to cash, wallets, cards or loans | Offered beside the categories as “Moved, not spent” | An ATM withdrawal is not spending |
| How sure the app is of a category | Not stored; `category_source` says what decided it | Every layer is an exact match, so a score would be made up |
| Unknown UPI payee | Treated as a person: ask before remembering | A personal QR code looks the same for a small shop and a friend |
| New keyword rule | Tried before all older ones | The newest wish should win; any rule can be moved to the front |
| Merging categories | Only within the same kind, and never the ones the app needs | Merging spending into income would change what the books say |
| Chart library | Recharts | Utkarsh's choice. Written for React, takes its colours from the theme, and is smaller than ECharts for these charts (about 135 KB against 181 KB) |
| Comparing a period that is still running | Only with the same number of days of the one before | Ten days of this month against all of last month would always look like a saving |
| “6 months” on the dashboard | The last six calendar months, ending with the current one | Half-years starting in January and July would show almost nothing each July |
| Shared costs with friends | One spending category, “Friends”, for both directions | Money sent adds to it and money sent back is taken off, so total spending shows only the user's own share, whoever paid first. Money back is not income |
| Finding recurring payments | The app suggests, the user confirms | Two equal payments to a friend a month apart may mean nothing; only confirmed ones count in totals |
| How many payments make a pattern | Two in a category that usually repeats, such as SIPs; three otherwise; four for weekly | Few false suggestions, without waiting months for the obvious ones |
| Amount and next date of a recurring payment | Worked out from its payments, not stored | They can't go out of date |
| A due date that passed | Counts as missed only when a statement reaches past it | Statements arrive late, so an unseen payment may still have been made |
| Free to spend | Also takes off investments and loan payments | They are not spending, but that money is no longer there to spend |
| Import failures | Logged apart from the import, without digits | An import disappears when the user retries or discards it, and the reason can hold part of an account number |
| Transfers the app can't pair | The user picks the other account in the category list; that bank's row may come later | NEFT and IMPS share no number in both statements, and guessing by amount alone could hide real spending |
| Where entries added by hand are shown | In the transaction list, among the bank's rows | A total on the dashboard opens this list, so both must hold the same payments |
| Entry that looks like a bank row | Always ask, never join by itself | Two payments of ₹50 in one week are common, and joining the wrong ones would hide spending |
| Several entries that were one bank row | The bank row is split between their categories, and the entries are kept outside the ledger | The bank row must count once with its own amount, and an undo has to bring back what the user wrote |
| An entry that is not the suggested bank row (27 December 2026) | “Different payment” is remembered for that pair only | Closing the question for good could hide the real bank row in a later statement, and the payment would count twice |
| Suggesting such a set | Only when exactly one set adds up, and all of it names that account | With many small amounts, some add up by chance |
| Changing or removing a budget | Counts from the month on screen; earlier months keep their limit | Raising a limit today must not make last month look better than it was |
| A budget on a category | Includes its sub-categories, which may have limits of their own | “Food” should cover groceries too; the overall total counts such money once |
| Yearly budgets | From 1 January, and left out of the monthly total | A yearly limit such as insurance has no fair share in one month |
| Last part of a split payment | Worked out by the app, not typed | The parts then always add up to what the bank shows |
| Total of a list filtered by category | Counts only the part of a split payment in that category | It has to agree with the dashboard number that opens the list |
| Splitting an entry added by hand | Not offered; add one entry for each part | The user types the amounts anyway, so a split would only be a second way to do it |
| Tags | On the ledger entry, without a colour, and allowed in a closed month | Both rows of a transfer are one event; a name is enough to tell tags apart; a tag changes no amount |
| Value of investments and loans | Typed by the user for a day, kept outside the ledger, and moved by the payments before and after it | No statement shows it; a profit nobody has paid out is not income, and the books stay as the bank has them |
| A loan with only payments known | Counted as zero and shown as “Not known” | The payments alone would look like something the user owns |
| Saved report | Keeps the filters, not the amounts; a month or year opens with the current one | It can't go out of date. Fixed dates are still possible with Custom |
| Dates in a CSV file | 2026-04-01, unlike dd/mm/yyyy on screen | A computer set to American dates would swap day and month without a warning |
| Who starts an admin's access | The admin asks with a reason, and the user answers | The user then never has to look up an admin, and knows what it is for |
| What the user can allow | What was asked, or less; for 1, 7 or 30 days | Showing more than needed should not happen by mistake |
| All-user totals | At least 10 people in each amount, sums only of the amounts shown, and only ended months | A total with hidden amounts in it, or a running month looked at twice, would give a single person's spending away |
| Where the user answers | A “Privacy” screen in the menu, with the number of open requests | There is no single Settings screen, and a request must not be missed |
| Money left in a budget at the end of a month | Not carried over | Simplest to follow; can be added later |
| Name of the app (27 December 2026) | Pennywhere. The folder, the repository, the packages and the `expense_tracker` databases keep their old names | English, easy to say, and not tied to rupees, because more currencies may come. Renaming the technical parts would only risk breaking a setup |
| Savings goals (27 December 2026) | A goal counts everything in its account, or only the amounts set aside for it. Only one goal for each account can count everything | Several goals can share an account without counting the same money twice, and a fund used for one goal needs no typing |
| Who owes what (27 December 2026) | Each person is an account in the ledger, so payments, splits and entries added by hand can be filed under them. “Friends” stays for shared costs that need no balance | The balance is added up from the entries. A separate list of debts could disagree with the payments |
| Loan planner (27 December 2026) | Its own table, apart from the ledger's Loans account. The EMIs since the typed day are taken off by calculation, and extra payments end the loan sooner with the same EMI | The ledger has one account for all loans and can't know a rate or the interest inside an EMI. Ending sooner saves the most interest |
| Forecast (27 December 2026) | Bank accounts only: the average of the last 3 full months, recurring payments on their due dates, and amounts the user plans. Months missing from the statements are estimated, two at most | Bank balances are the only ones a statement proves. An average is easy to explain and check, and needs no AI |
| Alerts (27 December 2026) | Worked out each time and shown only in the app; just what was read is stored | Late statements and corrected categories would make stored messages wrong. Email needs a mail service, which can be added later |
| Landing page (27 December 2026) | Part of the same React app, at `/` for visitors. GSAP for motion, and the typeface Anek Latin (open licence) served by the app itself | One place to run and one set of colours. GSAP can hold a section while scrolling and is free to use. A typeface from another server would tell that server who visits |
| Second look of the landing page (27 December 2026) | Coins as the main picture, full-width colours and very large type | The first look was a row of grey boxes like the app itself. In the wide window of a laptop it looked small and empty |
| Third look of the landing page, chosen on 1 January 2027 (27 December 2026) | A plain page where 62 pieces, one for each ₹1,000, form a new shape for each feature while you scroll | A minimal page with many small animations was asked for. One set of pieces keeps them one story. Utkarsh chose it over the first two looks. The second look stays on its own branch, unused |
| Passkeys (27 December 2026) | Beside the password, not instead of it. `laravel/passkeys` checks them, with the app's own addresses and replies. Adding one asks for the password | Laravel's own package, so no home-made cryptography. There is no password reset yet, so a lost device must not lock anyone out |
| Emails (28 December 2026) | Only two: a link for a new password and a link to confirm an address. Sent through Utkarsh's own Gmail with an app password, by a background job | No new account or cost. Any other mail service needs only other values in `.env`. Gmail's daily limit is fine for a few users, not for a public app |
| An email that is not confirmed (28 December 2026) | A note in the app, nothing blocked | A broken mail setup must not lock people out, and accounts made before this have no confirmed address |
| Desktop app (1 January 2027) | For Ubuntu, in a project of its own. Electron for the window, FrankenPHP for the server, and the MySQL of the computer. It takes the code from here, and starts with empty books of its own | Utkarsh's request. NativePHP supports only SQLite, which has no exact decimals. Tauri uses another browser engine, so every screen would need checking again |
| Docker (1 January 2027) | `docker compose up` for daily work, with a database of its own. Two images for a server: PHP (API, worker and migrations) and nginx with the website. MySQL 8.4 | One command on a new computer. One address for website and API keeps sign-in cookies working. Support for MySQL 8.0 has ended, and 8.4 gets updates for years |
| Releases (1 January 2027) | Blue-green with a 10% canary, in short shell scripts around Docker Compose and Caddy. The old version keeps running until the next release. Playwright for the one browser test | Kubernetes does the same with far more parts. Keeping the old version up makes going back take a second, for about 110 MB of memory |
| Server (1 January 2027) | One AWS server for staging and production, made by one CloudFormation file. GitHub signs in with OIDC and starts one fixed script through Systems Manager. An internet address each | Everything goes away by deleting the stack. No SSH and no stored AWS key. Two addresses cost a little more than one, and need no extra web server in front |
| Dropdown lists | Chrome's newer list that opens beside the field (`appearance: base-select`), styled once in `index.css` | The ordinary one covered the pointer when the list was long, so a single click picked a wrong category. Browsers without it keep their own list |

## Dropped or replaced

Older notes may still mention these. Don't bring them back.

- Laravel 12. Replaced by 13.
- Storing money as whole paise, or as floats. Replaced by `DECIMAL(15,2)`.
- `nwidart/laravel-modules` and per-module folders.
- An admin unlocking a closed month. Only the user can.
- Admins seeing everything except bank details, or one user's totals without permission.
- Storing bank passwords. The first idea mentioned it; the app never needs them.
