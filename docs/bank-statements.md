# Bank statements: layouts and parsers

First banks: SBI, IndusInd Bank, Airtel Payments Bank, built in that order.

All three statements are tables with a running balance after every row, so one parent class does the shared work and each bank gets a small class that extends it. The table comes from screenshots; what the real PDFs confirmed or changed is noted below.

|  | SBI | IndusInd Bank | Airtel Payments Bank |
| --- | --- | --- | --- |
| Date | Value Date and Post Date, `DD/MM/YYYY` | Date, `DD Mon YYYY` | Date, `DD-MM-YYYY` |
| Description column | Details | Particulars | Particulars |
| Reference | Column is empty; the UPI number is inside Details | Bank’s own number; the UPI number is inside Particulars | Transaction ID; the UPI number (RRN) is inside Particulars |
| Money out, money in | Debit, Credit | Withdrawal, Deposit | Debit, Credit |
| Empty amount shown as | - | 0.00 | - |
| Row order | Oldest first | Newest first | Oldest first |
| Who was paid | Short name and shortened UPI ID | Short name and UPI ID | UPI ID only |

## One parent class, one small class per bank

| Class | What it does |
| --- | --- |
| `BaseStatementParser` (parent) | Opens the PDF, finds the table, joins wrapped lines, reads dates and amounts, checks every balance, builds the duplicate check, returns rows in one standard shape |
| `SbiParser`, `IndusIndParser`, `AirtelParser` | State only what differs: column names, date format, row order, and how to find the name and UPI number in a description |
| `LayoutParser` (future scope) | Reads those same differences from a layout you set on screen, so a simple new bank needs no code |

A future bank with different columns gets its own class and changes only the steps it needs. The rest of the app always receives the same standard row, so nothing else changes.

## What the samples changed in the design

- **Check every row, not just the total.** No opening balance is visible in the samples, so the app works it out from the first row. Then each balance must follow from the one before. A break shows exactly where a row is missing.
- **Don’t trust the header balance.** SBI’s “Clear Balance” is for the day of download, which can be weeks after the statement period ends.
- **Include the balance in the duplicate check.** SBI can show two rows with the same date, text and amount that are both real.
- **Pair transfers by UPI number.** The same payment should carry the same 12-digit number in both banks’ statements. Your own UPI IDs are the second clue. SBI prints only the first 8 to 10 characters of an ID, so there the bank code beside it has to fit too.
- **Link refunds to the original payment.** IndusInd shows a reversed UPI payment as a credit with the same UPI number. It must cancel the spending, not count as income.
- **Repair broken words.** Descriptions wrap mid-word, such as “VP” on one line and “A” on the next.
- **Ask once for a shop’s name.** Airtel often gives only a code such as a Paytm QR ID. You name it once and the app remembers.
- **Hide account numbers inside descriptions.** IndusInd’s interest rows contain the full account number. Mask all but the last four digits before the row is saved.
- **Keep both SBI dates.** Value Date is the transaction date for now and Post Date is saved beside it. Check this choice, and which date the row order follows, against the real statements.

## How the parser finds rows

`pdftotext -bbox` gives every word with its place on the page. `BaseStatementParser` then:

1. finds the header line holding the money out, money in and balance columns
2. starts a row at each line that begins with a date and ends with a balance
3. shares the description lines between neighbouring rows at the widest gap, so dates may sit at the top or the middle of a row
4. checks every balance against the one before it. A statement with a break can be viewed but not confirmed.

Known limit: a missing first or last row can't be seen from the balances alone. The preview warns when the opening balance differs from the end of the previous statement.

A header can be missing from the text. In SBI's account statement PDF only the word “Balance” is text; the other headings are not. The columns are then worked out from the rows themselves: reference, money out, money in, balance. The balance check would show it if a bank used another order.

**SBI works on a real statement** (Utkarsh, 26 December 2026). A real Airtel statement was read with every balance correct; the repairs below came from it and still need a second look on that statement.

**IndusInd works on a real one-page statement** (Utkarsh, 26 December 2026). It was built from a masked layout, which showed:

- Lines are cut at whatever letter reaches the edge of the column, even inside a UPI number, so the parser joins them without a space. A space that fell exactly at the cut can be lost, such as in a person's name.
- The account number is in the “Account Summary” table, under “Account No.”
- The row order can't be seen in a masked layout. Every parser uses its bank's usual order, unless the balances only add up the other way round.
- Not seen yet: a statement of several pages with rows, and descriptions other than UPI and interest, such as NEFT or IMPS. Their text is kept, but no name is taken from it.

## Description patterns

Read from screenshots, with every real value replaced by a placeholder. Confirm the spacing and line breaks against text extracted from the real PDFs.

**SBI** (amounts use thousands commas; the table header repeats on each page)

```
WDL TFR UPI/DR/<12-digit UPI no>/<short name>/<bank code>/<short UPI ID>/UPI <digits> AT <branch code> <BRANCH>
DEP TFR UPI/CR/<12-digit UPI no>/<short name>/<bank code>/<short UPI ID>/... 
DEP TFR NEFT*<IFSC>*<reference>*<sender> ...
DEP TFR UPI/REF/<12-digit UPI no>/CR ...      (looks like a refund; carries no name)
ATM WDL ATM CASH <number> <ATM location>
DEBIT ACHDr <mandate code> <company>          (automatic debit, such as a SIP)
```

**IndusInd Bank** (newest row first; an empty amount is 0.00)

```
UPI/<12-digit UPI no>/DR/<short name>/<bank code>/<UPI ID>
UPI CreditAdj - <12-digit UPI no>             (reversed payment: link to the original)
<full account number>:Int.Pd:<from> to <to>   (interest: mask the account number)
```

**Airtel Payments Bank** (page 2 onward repeats a short customer header; each page can end with a footer block)

```
PAYMENT MADE VIA UPI TO VPA <UPI ID> AGAINST RRN <12-digit UPI no>
PAYMENT RECEIVED VIA UPI FROM VPA <UPI ID> FROM RRN <12-digit UPI no>
PAYMENT RECEIVED FOR FIRST LOAD IN CKYC FLOW
```

Airtel cuts descriptions after every 26 characters, even inside a word, so the parser joins the pieces again. The last row of a page can continue at the top of the next one. A UPI description is known to be complete when it ends with its 12-digit RRN; for other descriptions the parser can't tell, so their text may stay cut there. Amounts are not affected.

Two things on the real statement cut a description short, and both are handled: a last letter that sticks out towards the amount columns, and small footer text printed over the last row of a page. If a new layout causes trouble, `php artisan app:statement-layout <file>` saves where words sit on the page with their content hidden, so it can be fixed without anyone reading the statement.

In the Airtel sample the running balance did not follow from the last visible row of page 1 to the first row of page 2, so a row may be hidden behind the page footer. The row-by-row balance check must catch this.

## Reading the PDF

- `qpdf` unlocks the PDF and `pdftotext` extracts the text. Give `qpdf` the password through standard input, never as a command argument, because arguments show in the computer's process list. Don't write the unlocked PDF to disk.
- Extract text first. Use OCR only as a fallback for scanned statements.
- Ask for the PDF password on every upload. Open the file during the upload request, never save or log the password, and pass only the extracted text to the queued job. The job must implement `ShouldBeEncrypted`, because the text would otherwise sit readable in the jobs tables. Keep statement text out of logs and error messages.
- Save nothing to the ledger until the user confirms the preview.

## Testing

Real PDFs and their passwords stay on Utkarsh's computer. **Never commit them, copy their contents into tests, or paste them into prompts or logs.** Build and test with made-up statements in the same layouts; Utkarsh then tries the real files through the import screen.

Cover at least: wrapped descriptions, newest-first order, two identical real rows, a missing row, overlapping statements, a refund, a transfer seen from both banks, a wrong password, and the same PDF uploaded twice.
