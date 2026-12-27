# Privacy

**In one sentence:** the screen where you decide whether an admin may see your money, and where you see each time they looked.

*Example: you write to the admin that your September total looks wrong. The admin can't see it, so they ask for access and give the reason. “Privacy” in your menu shows a 1. You allow “Only my totals” for 1 day. Tomorrow it ends by itself.*

## How it works

1. An admin asks, for your totals or for your totals and transactions, and has to give a reason.
2. You allow it for 1, 7 or 30 days, or decline. You can show less than what was asked, but never more by mistake.
3. While it is allowed, the admin can look but change nothing. Each look is written down with the time and the months they looked at.
4. “Stop access” ends it at once. Otherwise it ends by itself.

## What an admin sees

| You allow | They see | They never see |
| --- | --- | --- |
| Only my totals | What you earned, spent and invested each month, and spending by category | Any single payment |
| My totals and transactions | Also each payment: date, amount, category and shop | The bank's text, UPI IDs, account numbers, names of people (“Person”, or “Lent or borrowed” for someone in [Who owes what](people.md)), your account names, tags and what you typed yourself |

The names of your categories are shown. So a category that you named after a person shows that name.

## Rules worth knowing

- If an admin can already see your totals and asks for your transactions too, you answer only about the transactions. The totals stay for as long as you allowed them, also when you decline.
- A permission is for the one admin who asked. Another admin has to ask too.
- An admin has only one open request to you at a time, and can take it back.
- Someone who stops being an admin loses the access with it.
- Old requests and looks stay on the list, so you can check them later.
- The server checks the permission on every request. When it has ended, the data isn't sent at all.

## Where it is in the code

| Part | File |
| --- | --- |
| Asking, answering, and the check with its log | `backend/app/Services/Access/AccessService.php` (`open()` is the only way in) |
| What the totals and transactions hold | `backend/app/Services/Access/SharedMoney.php`, `backend/app/Http/Resources/Access/SharedTransactionResource.php` |
| Who may answer or take back | `backend/app/Policies/AccessGrantPolicy.php` |
| Your screen | `frontend/src/features/access/` |
| The admin's side | `frontend/src/features/admin/UserMoneyPage.tsx`, `AskDialog.tsx` |
| Tables | `access_grants`, and each look in `audit_logs` |

## Questions you may be asked

**Can the admin look without me knowing?** Not through the app: the look is written down before any data is read. Whoever runs the server can open the database itself, as with any app that isn't encrypted from end to end.

**What if I never answer?** Then nothing is shared.
