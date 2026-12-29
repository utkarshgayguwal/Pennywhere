# Categories, shops and rules

**In one sentence:** the app suggests what each payment was for, from what you taught it first and from keywords second.

Three screens belong together: **Categories** (what a payment can be for), **Shops and people** (who you pay) and **Keyword rules** (text that points to a category).

## How a row gets its category

The app tries these in order and stops at the first that fits:

| | Question | Example |
| --- | --- | --- |
| 1 | Did you already mark this as a transfer from the other bank? | The ₹500 you sent from SBI arrives in IndusInd |
| 2 | Is it a refund, with the same UPI number and amount as an earlier payment? | ₹250 comes back from a café. It goes to the category of that payment |
| 3 | Is it the other side of a payment in another of your accounts? | Same UPI number and amount, so it is a transfer |
| 4 | Did it go to, or come from, one of [your own UPI IDs](bank-accounts.md)? | You send ₹500 from SBI to your IndusInd ID, so it is a transfer |
| 5 | Do you have a remembered category for this shop or person? | You once chose *Mess* for this shop |
| 6 | Does a keyword rule match the description? | “swiggy” means *Eating out* |
| 7 | Nothing fits | *Uncategorized*, and it shows under “Needs review” |

What you choose yourself always wins. Every answer comes from a fixed rule, so the app doesn't show a “how sure am I” number.

## Shops and people

- The app recognises who you paid from the UPI ID. Several IDs of one phone number count as the same person.
- IDs that payment companies give to businesses, such as a Paytm QR, count as a **shop**. Anything else counts as a **person**.
- When you change the category of a payment to a **shop**, the app remembers it for later payments. For a **person** it asks first, because one friend can receive rent today and a dinner share tomorrow. It also asks when you file a shop payment under someone from [Who owes what](people.md).
- If the same shop appears twice, merge the two.

## Keyword rules

- The first rule that matches wins. A new rule goes to the front, and any rule can be moved there.
- Before you save a rule, the screen shows which of your transactions it would match.
- “Only at the start of a word” keeps “uber” from matching “Kuber”.
- You start with keywords for well-known Indian shops. They are yours, so you can change or delete them.

## Categories

- They nest two levels deep, such as Food › Groceries. A parent's total includes its sub-categories.
- A category that is in use is archived, not deleted, so old reports still add up.
- **Merging** moves everything from one category to another of the same kind, with its budget and rules.
- Four kinds exist: spending, income, investments, and “moved, not spent” (cash, wallets, cards, loans).
- **Friends** is one category for both directions. You pay ₹900 for dinner and get ₹600 back: it shows ₹300, your own share. To follow a balance for one person instead, add them under [Who owes what](people.md); they can then be chosen like a category.

## Rules worth knowing

- Changing a rule or a shop updates statements that wait for review, never the ledger. Change older payments on the Transactions screen.
- *Uncategorized* and the other accounts the app itself needs can be renamed, but not removed.

## Where it is in the code

| Part | File |
| --- | --- |
| The order above | `backend/app/Services/Imports/CategorySuggester.php` |
| Shop or person | `backend/app/Parsers/Payee.php`, `backend/app/Services/Merchants/` |
| Categories and rules | `backend/app/Services/Categories/` |
| What a new user starts with | `StarterChartOfAccounts.php` and `StarterRules.php` there |
| Screens | `CategoriesPage`, `MerchantsPage` and `RulesPage` in `frontend/src/features/settings/` |
| Tables | `ledger_accounts` (categories), `merchants`, `merchant_aliases`, `categorization_rules` |

## Questions you may be asked

**Why is a category a “ledger account”?** Because an entry says where money went, and “Groceries” is a place it can go, just like a bank account. One table then serves both the simple and the accountant's view.
