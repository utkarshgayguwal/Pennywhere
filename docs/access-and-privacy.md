# Admin access and privacy

Two roles, `admin` and `user`, through `spatie/laravel-permission`. "You" means the person using the app.

## What an admin can see

An admin sees how the app is doing at all times, and one person’s money only while that person allows it. That includes monthly, quarterly, 6-month and yearly totals.

**Built.** The Admin screen with users, counts and import health came at the end of stage 1. Permission, its log and the all-user totals came at the end of stage 2.

| What | When an admin sees it |
| --- | --- |
| Name, email, status, join date, last login | Always |
| Number of accounts and imports, last import date, import failures | Always |
| Spending totals across all users together, by month and category | Always, once at least 10 users are in the figure |
| One user’s totals by month, quarter, 6 months and year | Only with that user’s permission |
| One user’s transactions | Only with that user’s permission, chosen separately |
| Account numbers, UPI IDs, PDFs, passwords | Never |

Reasons for import failures reach an admin with every digit removed, because they can hold an account number or a date.

The user picks what to share (totals only, or totals and transactions) and for how long: 1, 7 or 30 days. They can stop it at any time. Suspending a user ends it too, because they can't sign in to do so.

**Why one person’s totals need permission too.** A yearly total with income shows roughly what someone earns, saves and owes, even without a single transaction. Similar apps work this way:

- [YNAB](https://www.ynab.com/blog/ynab-privacy) staff need the customer’s approval, and each access is recorded with a reason, start and end time.
- [Copilot](https://www.copilot.money/privacy-and-security) staff look only when needed to provide the service, such as a help request, or with consent.
- The pages I read for [Monarch](https://help.monarch.com/hc/en-us/articles/360048393572-Privacy-and-Security) and [Lunch Money](https://lunchmoney.app/privacy) don’t say when staff may look.

India’s data protection law points the same way: its main duties on notice and consent are [due to start on 13 May 2027](https://www.tcsa.in/learn/is-the-dpdp-act-in-force). Get proper legal advice before opening the app to the public.

While permission is active:

- Account numbers, UPI IDs, PDFs and passwords are still never sent to an admin.
- An admin sees a clean shop name or “Person”, never the bank’s raw description.
- Each view of money data is logged, and the user can see that log.
- The backend leaves hidden data out of the reply, so nothing depends on React hiding it.

How it is enforced: `AccessService::open()` refuses without an active permission of that user for that admin, and writes the look into `audit_logs` before any money is read. Every endpoint that shows an admin one user's money calls it first. What a shared payment holds is listed in `SharedTransactionResource`, and a test checks the whole reply.

**All-user totals.** The limit of 10 users counts for each amount (one category in one month), not only for the table. An amount with fewer people is also left out of the sums, and only months that have ended are shown, so nobody's spending can be worked out by subtracting.

## Always

- Never ask for or store bank login passwords or UPI PINs.
- Never store PDF passwords.
- Encrypt saved account numbers (`bank_accounts`) and the user's own UPI IDs (`upi_ids`) with Laravel's encrypted casts.
- Mask full account numbers inside bank descriptions before saving them. UPI IDs inside descriptions, and in merchant patterns, stay readable so that search and rules work. They are never sent to an admin.
- Encrypt queued jobs that carry statement text.
- Never store uploaded PDFs. Read them during upload and throw them away.
- Database errors are logged without the values, because those can be bank descriptions.
- Laravel Boost is limited to `expense_tracker_test` in `.mcp.json`, so real data in `expense_tracker` is not offered to a coding assistant.
- Create the first admin with a terminal command. Sign-up on the website only ever gives the `user` role.
- No "log in as user" feature.
- Policies check ownership on every record, and every query is limited to the signed-in user. The only exception is an admin read covered by an active `access_grants` row.
- An admin can't close or reopen anyone's month.
- The app sends nothing to an AI service. Only an AI app that the user connects can ask, and it gets totals and the names the user gave to categories, goals, loans and tags, never a payment, shop, person, account number or UPI ID. See `docs/modules/ai-apps.md`.

## Emails

The app sends a link for a new password and a link to confirm an address. Both go through the mail service set in `backend/.env`, which is Gmail for now, so Google sees the address and the link. They never contain a name, an amount or anything from a statement. They wait in the queue encrypted, because the first one opens an account.
