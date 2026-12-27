# Reports

**In one sentence:** pictures and tables over a longer time, which you can save under a name or open in a spreadsheet.

## Money flow

*Example: in April you earned ₹50,000. ₹20,000 went to rent and food, ₹10,000 into a fund, and ₹20,000 was left over.*

The picture shows this as bands. Their width is the amount: on the left where money came from, on the right where it went.

- **Both sides are always equal.** If less went out than came in, the rest is called “Left over”: it is still in your bank, wallet or cash. If more went out, the difference is “Money you already had”.
- **Moving your own money is left out**, such as a transfer to your other bank or cash from an ATM.
- **Money can go the unusual way.** When a refund is larger than the spending in that category, it is on the left as “Refunds: Travel”. Selling a fund shows as “Taken out of Mutual funds”.
- **Money between you and other people** shows as “Lent or given back” or “Got back or borrowed”, all people together.
- What an account held when its records started is not counted as money that came in.
- The picture shows at most eight bands on each side. The lists below it name everything, and lead to the payments.

## Categories by month

One row per category and one column per month, with the total and the average. It answers “is my food spending going up?”.

- Choose spending, income or investments.
- Click a category to see it in the chart. Click an amount to see its payments.
- Sub-categories are part of their parent. Refunds are taken off.
- The average counts every month on screen, also those without spending and the one that is still running.
- At most 24 months at a time.

## Saving

“Save this report” and, on the Transactions screen, “Save this list” keep your filters under a name. You find them at the top of Reports.

- **Only the filters are saved, not the amounts.** So it always shows what is in your ledger now.
- A month, quarter, 6 months or year opens with the **current** one. For fixed dates, choose Custom before you save.
- For a transaction list you choose the dates when you save it. The typed ones stay as they are. “This month”, “Last month”, “This quarter”, “Last 6 months” and “This year” move along: a list saved in December with “This month” shows January when you open it in January.
- To change a saved one, remove it and save again.

## Opening it in a spreadsheet

“Download CSV” gives a file that Excel and Google Sheets open.

- The transactions file has all pages of the list with its filters, not only the page you see.
- A split payment gets a row for each part, so that adding up a category is right.
- Dates are written as 2026-04-01 in the file. With 01/04/2026, a computer set to American dates would read 4 January without a warning.
- Text that a spreadsheet would run as a formula gets a `'` in front. Whoever sends you money can choose some of that text, so this keeps the file safe.
- The file is not protected. Anyone who has it can read your transactions.

## Where it is in the code

| Part | File |
| --- | --- |
| Money flow | `backend/app/Services/Reports/MoneyFlow.php` |
| Categories by month | `backend/app/Services/Reports/CategoryReport.php` |
| The files | `backend/app/Services/Reports/Csv.php`, `backend/app/Services/Transactions/TransactionExport.php` |
| Dates that move along | `frontend/src/features/reports/movingDates.ts` |
| Which filters can be saved | `backend/app/Enums/SavedScreen.php` |
| Screens | `frontend/src/features/reports/` |
| Table | `saved_views` (screen, name, filters) |

## Questions you may be asked

**Why is “Left over” not the same as “Free to spend” on the dashboard?** “Free to spend” also takes off recurring payments that are still to come this month. “Left over” only looks at what already happened.
