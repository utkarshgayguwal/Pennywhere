# Import

**In one sentence:** a statement PDF becomes a list of rows, the app proves that none is missing, and nothing reaches your ledger until you say so.

It reads SBI, IndusInd Bank and Airtel Payments Bank. The layouts themselves are described in [bank statements](../bank-statements.md).

## Before the first import

Add the account under **Bank accounts**, once. Every statement belongs to one account: its bank decides how the PDF is read, and its place in the ledger is where the rows go. Until you have an account, the Import screen shows a link to add one instead of the upload form. See [Bank accounts](bank-accounts.md).

## What happens to a PDF

1. **You choose the account, upload the PDF** and type its password if it has one. The password is used once to open the file. It is never stored or logged.
2. **The text is taken out.** `qpdf` unlocks the PDF and `pdftotext` returns each word with its place on the page. The PDF itself is thrown away.
3. **A background worker reads it.** This is why `php artisan dev` must be running. The words travel to it encrypted.
4. **The parser of that bank finds the rows.** It looks for the header, starts a row at each line with a date and a balance, and joins descriptions that were cut over several lines.
5. **Every balance is checked** against the one before it (see below).
6. **Rows you already have are left out**, so statements may overlap.
7. **Long account numbers inside descriptions are hidden**, except their last four digits. UPI IDs stay readable, because search needs them.
8. **Each row gets a suggested category.** See [Categories](categories.md).
9. **You look at the preview**, change what is wrong and press “Add to my ledger”. All rows are added, or none. “Discard” throws the preview away.

## How it knows that no row is missing

The bank prints a balance beside each row, and each must follow from the one before:

| Row | Amount | Balance the bank printed | Expected | |
| --- | --- | --- | --- | --- |
| Start | | ₹10,000 | | |
| Café | −₹250 | ₹9,750 | ₹10,000 − ₹250 = ₹9,750 | Fits |
| Fuel | −₹500 | ₹9,150 | ₹9,750 − ₹500 = ₹9,250 | ₹100 is missing |

A statement with a break can be looked at but not added. One thing can't be seen this way: a missing first or last row. So the preview also warns when a statement starts with another amount than your previous one ended with.

## Rules worth knowing

- One statement per account waits for review at a time. Finish or discard it first.
- The same PDF can't be added twice. A repeated row in another PDF is recognised by its date, amount, direction, description, reference and balance together.
- Two equal payments on one day are both kept, because their balances differ.
- A statement that is in the ledger can't be discarded any more.
- A row for a closed month is refused until you reopen that month.
- The limit is 10 MB, or less when PHP's own limit is lower.
- A scanned PDF has no text, so it can't be read.

## Where it is in the code

| Part | File |
| --- | --- |
| Upload and discard | `backend/app/Services/Imports/StatementImportService.php` |
| Open the PDF | `backend/app/Services/Imports/PdfTextReader.php` |
| Background work | `backend/app/Jobs/ProcessStatementJob.php` |
| Rows, duplicates | `backend/app/Services/Imports/StatementProcessor.php` |
| What all banks share | `backend/app/Parsers/BaseStatementParser.php` |
| What differs per bank | `SbiParser.php`, `IndusIndParser.php`, `AirtelParser.php` beside it |
| Into the ledger | `backend/app/Services/Imports/ImportPostingService.php` |
| Screens | `frontend/src/features/imports/` |
| Tables | `statement_imports`, `bank_transactions`, `import_failures` |

## Questions you may be asked

**How would you add a bank?** Write one small class that extends `BaseStatementParser` and says only what differs: column names, date format, row order and how to find the name of who was paid. Nothing else changes.

**Is an AI reading the statements?** No. It is fixed code that goes by the place of each word on the page, and nothing is sent anywhere.

**A bank changed its layout. Now what?** `php artisan app:statement-layout <file>` saves where the words sit with their content hidden, so the parser can be fixed without anyone reading the statement.
