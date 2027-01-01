# How each module works

Start here if you have been away for a while. Each file explains one part of the app in plain words, with an example, so that you can explain it to someone else. All amounts are made up.

## The app in one minute

First you add your bank account, once. Then you upload a statement PDF of that account. The app reads its rows, checks that no row is missing, and suggests a category for each one. After you agree, every row becomes an entry in a **ledger**: a list that says where money left and where it went. Every other screen only adds up that ledger in its own way.

```
Your bank account (added once)
      │
      ▼
Statement PDF ──> Import ──> you check it ──> Ledger ──┬──> Dashboard
                    ▲                           ▲      ├──> Budgets
      Categories, shops and rules        Transactions  ├──> Recurring payments
      (suggest a category)               (correct it)  ├──> Tags
                                                       ├──> Who owes what
                                                       ├──> Net worth ──> Goals
                                                       ├──> Reports
                                                       └──> Month close
```

One example, all the way through: you pay ₹250 at a café from your SBI account.

1. You add your SBI account under **Bank accounts**. This is needed once per account, because every statement belongs to one.
2. You upload the statement and choose that account. **Import** reads the row and sees that the balance went from ₹10,000 to ₹9,750, so it fits.
3. **Categories** finds the keyword of a rule in the text and suggests *Eating out*.
4. You press “Add to my ledger”. The **ledger** gets one entry: ₹250 left SBI, ₹250 went to Eating out.
5. The **dashboard** shows ₹250 more spent, and the Food **budget** has ₹250 less left.
6. At the end of the month, **month close** checks that SBI holds ₹9,750 in the app and at the bank.

## The files

| Module | Question it answers |
| --- | --- |
| [Landing page](landing-page.md) | What does a visitor see before signing in? |
| [Sign-in](sign-in.md) | Who are you, and who may see what? |
| [Bank accounts](bank-accounts.md) | Which accounts do I have, and what did they start with? |
| [Import](import.md) | How does a PDF become rows I can trust? |
| [Categories, shops and rules](categories.md) | How does the app know what a payment was for? |
| [Transactions](transactions.md) | How do I find and correct a payment? Also transfers, cash entries and splits |
| [Ledger](ledger.md) | What is the record behind all the numbers? |
| [Dashboard](dashboard.md) | Where did my money go? |
| [Recurring payments](recurring.md) | What leaves every month regardless? |
| [Budgets](budgets.md) | How much may I still spend? |
| [Goals](goals.md) | Do I save enough for what I want? |
| [Loans](loans.md) | When does my loan end, and what do I save by paying extra? |
| [Who owes what](people.md) | Who still has to pay me back, and whom do I owe? |
| [Forecast](forecast.md) | What will my bank accounts hold in the coming months? |
| [Alerts](alerts.md) | What needs my attention now? |
| [Tags](tags.md) | What did the whole trip cost? |
| [Net worth](net-worth.md) | What do I own, less what I owe? |
| [Reports](reports.md) | How does it develop over time, and how do I get it into a spreadsheet? |
| [Month close](month-close.md) | Do my books agree with the bank? |
| [Privacy](privacy.md) | Who may see my money, and who looked? |
| [AI apps](ai-apps.md) | How can my own AI app answer questions about my money? |
| [Admin](admin.md) | Is the app healthy? |
| [Desktop app](desktop-app.md) | How does Pennywhere run in its own window, without the website? |
| [Docker](docker.md) | How do I start the whole app with one command? |
| [Automatic checks](ci.md) | Who checks a change before it counts? |
| [Releases](releases.md) | How does a new version reach users, and how do we go back? |
| [A server on AWS](aws.md) | How do we put the app online for a day, and remove it again? |
| [How it is built](how-it-is-built.md) | What happens in the code between a click and the answer? |

## Words used everywhere

| Word | Meaning |
| --- | --- |
| Bank row | One line of your statement. The app never changes what the bank printed |
| Entry | One event in the ledger, with at least two sides: where money left and where it went |
| Category | What a payment was for. In the ledger it is an account, like your bank account is |
| Transfer | Money moving between two of your own accounts. Not spending, and not income |
| Refund | Money that comes back for a payment. It lowers the spending and is not income |

## Keeping these files right

A change to how a module works is finished only when its file here says so too. Change the file in the same piece of work, and add a file and a row above for a new module. For the reasons behind a choice, see [decisions](../decisions.md); for what comes next, see the [build plan](../build-plan.md).
