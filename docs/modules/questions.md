# Questions

**In one sentence:** you type a question in plain words, and the app answers it from your ledger with fixed patterns, without AI.

## Example

You type “compare food this month and last month” above your transactions. The answer shows both amounts side by side and “₹300.00 more for Dec 2026 than for Nov 2026.” The list below shows the payments of the first amount, and “Show payments” switches to the other.

## What you can ask

| Shape | Examples |
| --- | --- |
| One amount | “food spending in March”, “how much to Swiggy this year”, “how much did I earn last month” |
| Two side by side | “compare travel this month and last month”, “food and travel in May” |
| The largest | “top 5 categories last quarter”, “top 10 shops this year”, “where did my money go last month” |

You can name a category, a sub-category, a shop, a person or a tag of your own. Without a name, say spent, earned or invested.

| Period | Meaning |
| --- | --- |
| this month, last month, last quarter, this year | Whole calendar periods. “Financial year” is April to March |
| last 30 days | 30 days that end today |
| last 3 months | The 3 whole months before this one |
| March | The latest March that has begun. “March 2025” is that one |
| January to March, since April, 12/06/2026 | As written, day first |
| nothing | All your records |

## How it works

1. The question is cut into words. Your own names are found first, and a longer name wins over a shorter one.
2. Then the periods are found.
3. Every word that is left must be one the app knows, such as “how much” or “compare”. If one is not, there is no answer.
4. An unknown word is looked up inside your names, so “cafe” finds “Sample Cafe”. When several fit, you choose.
5. The amounts are added up from the ledger, and the same filters are set on the list below.

## Rules worth knowing

- **It never guesses.** “Food except Swiggy” gets no answer, because “food” alone would be wrong. The app names the word it does not know, and offers to search for it.
- Refunds are taken off a category, as on the dashboard. The answer says how much went out and how much came back.
- For a shop or person, the answer is what you paid them. What they paid you is shown, but not taken off. “How much from Rahul” gives what you received.
- A tag adds up spending only, as on the tags screen.
- “Top shops” and “top people” give one list of both, because the app only guesses from the UPI ID which one it is.
- When the period reaches past your newest bank payment, the answer says so. ₹0 for last month may only mean that its statement is not imported.
- After “to”, “from” or “at”, a name that is both a category and a shop means the shop.
- When you change a filter, the answer goes away, because the list is then about something else.
- The app does not store your question (your browser keeps it in its history, like any address), and it is not sent to any outside service.

## Where it is in the code

| Part | File |
| --- | --- |
| Shapes and the words it knows | `backend/app/Services/Questions/QuestionReader.php` |
| Periods | `backend/app/Services/Questions/PeriodReader.php` |
| Your own names | `backend/app/Services/Questions/NameFinder.php` |
| The answer | `backend/app/Services/Questions/QuestionService.php`, with sums from `backend/app/Services/Reports/LedgerTotals.php` |
| Question box and answer | `frontend/src/features/questions/` |
| Dashboard block | `backend/app/Widgets/AskWidget.php` and `frontend/src/widgets/AskWidget.tsx` |

It has no table of its own.

## Questions you may be asked

**Why not use AI?** It would send your payments to another company and could answer wrongly with confidence. Fixed patterns understand less, but what they answer is added up from your ledger.

**How would you teach it a new word?** Add it to the word lists at the top of `QuestionReader.php`, with a test.
