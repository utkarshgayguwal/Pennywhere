# Who owes what

**In one sentence:** money you lent and borrowed, with one balance for each person.

## Example

| What happens | What you do in the app | Asha's balance |
| --- | --- | --- |
| You send Asha ₹2,000 over UPI | Choose *Asha* as the category of that payment | Owes you ₹2,000 |
| Asha gives back ₹500 in cash | “Add payment”, “Asha gave me money”, received in Cash | Owes you ₹1,500 |
| Asha pays ₹300 for your dinner | “Add payment”, “Asha paid for me”, *Eating out* | Owes you ₹1,200 |

Your spending is ₹300, for the dinner. The ₹2,000 is not spending, because it is still yours. The ₹500 is not income, because it was yours before.

## How to use it

1. Open **Who owes what** and press **Add person**. If something was owed before your records start, say who owed it and how much.
2. File payments under that person:

| The payment | Where |
| --- | --- |
| Is in a bank statement | In the import preview or on the Transactions screen, choose the person as its category, under “Lent and borrowed” |
| Was in cash, or isn't in a statement yet | **Add payment** beside the person: “I gave Asha money” or “Asha gave me money” |
| Was made by them for you | **Add payment** beside the person: “Asha paid for me”, and what it was for |
| Was only partly for them | “Split between categories…”, such as ₹300 *Eating out*, ₹300 *Asha* and ₹300 *Ravi* |

3. The screen shows what is owed to you and what you owe, the largest amount first. People with a balance of zero are under “Settled”.

## Friends or a person?

| | Use | Because |
| --- | --- | --- |
| Shared costs you don't want to follow for each friend | The category *Friends* | It shows your own share as spending |
| Money that somebody has to give back | A person here | It keeps a balance until it is settled |

Use one of the two for the same money, not both.

## Rules worth knowing

- “Add payment” is always about the person you pressed it for. To move a payment to someone else, edit it on the Transactions screen.
- **They will never pay it back?** Press “Add payment” beside them, choose “Asha paid for me” and a category such as *Family and gifts*. The balance goes down and the amount becomes spending.
- **A shop is not remembered for a person by itself.** You pay a café bill for Asha, but the next bill there is your own. The app asks “Always use Asha for this shop?” instead.
- **“Free to spend” takes off what you lent** and adds what came back, because that is money you can or can't use now.
- **Net worth counts both directions:** someone who owes you is under “You own”, and someone you owe is under “You owe”.
- “Owed before your records” counts from the day you typed it. It moves no money in reports.
- A person with payments can't be removed. Give those payments another category first.
- Nothing in a closed month changes until you reopen it.
- There is no interest and no date to pay back. For a bank loan with EMIs, use [Loans](loans.md).
- An admin you allowed to see your transactions sees “Lent or borrowed”, not the name.

## Where it is in the code

| Part | File |
| --- | --- |
| Balances, adding and removing people | `backend/app/Services/People/PeopleService.php` |
| Not remembering a shop | `learn()` in `backend/app/Services/Merchants/MerchantService.php` |
| Screen and dialog | `frontend/src/features/people/` |
| Dashboard block | `backend/app/Widgets/PeopleWidget.php` and `frontend/src/widgets/PeopleWidget.tsx` |
| Table | None of its own. Each person is a row in `ledger_accounts` with subtype `person`, below the heading “Lent and borrowed” |

## Questions you may be asked

**Why is a person an account in the ledger?** Lending moves money from your bank to “what Asha owes me”, just as an ATM moves it from your bank to your cash. So the balance is only added up from entries, and it can't disagree with them.

**Does Asha see any of this?** No. It is only your own record.

**Is this the same as “Shops and people”?** No. That screen lists everyone your bank statements name. This one has only the people you added to follow a balance.
