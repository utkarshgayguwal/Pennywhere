# Admin

**In one sentence:** an admin sees who uses the app and whether statements can be read, and one user's money only while that user allows it.

## What the screen shows

- **App health** over the last 30 days: new and active users, statements that could not be read, and how each bank is doing.
- **Stuck statements:** still being read after 5 minutes. This usually means that the background worker isn't running.
- **Latest problems:** the reason a statement failed, with every digit removed, because a reason could hold part of an account number.
- **Spending of all users together**, by month and category.
- **Users:** name, email, join date, last sign-in, number of accounts and statements, problems and status. In the “Money” column an admin asks for access, and opens what a user has allowed.

## Seeing one user's money

*Example: Asha writes that her September total looks wrong. The admin chooses “Ask for access” beside her name and types why. Asha finds the request on her Privacy screen and allows her totals for 1 day.*

The user decides what to show and for how long, and sees every look. That part has its own guide: [Privacy](privacy.md).

## Spending of all users together

*Example: 12 people bought groceries in April, and 3 paid for travel. The table shows Food for April, and leaves Travel out.*

- An amount is shown only when at least 10 people are in it. Other amounts are left out of the totals too. Otherwise the total less the amounts shown would tell what those few people spent.
- Only months that have ended are shown. Looking twice at a running month would show what someone spent in between.
- Categories are put together by name, with their sub-categories. A category that only a few people made never reaches 10.
- With fewer than 10 users the table is always empty.

## How it works

1. The first admin is made in the terminal: `php artisan app:create-admin`.
2. The menu shows “Admin” only to admins. The server checks the role again on every request, so knowing the address doesn't help.

## Rules worth knowing

- An admin can suspend a user, but can't sign in as someone else, can't change anyone's data, and can't close or reopen anyone's month.
- Account numbers, UPI IDs, the bank's text and passwords are never sent to an admin.

## Suspending a user

*Example: someone's laptop was stolen, and they ask you to lock their account. You press “Suspend” below their name, and “Let in again” when it is sorted out.*

- They are stopped on their next click and can't sign in. Their data stays exactly as it is.
- Whatever they allowed an admin to see ends at once, and open requests are taken back, because they can't sign in to stop it themselves. It doesn't come back when they are let in again.
- An admin can't be suspended. So nobody can lock out themselves, or the last person who could undo it.
- Who did it, and when, is kept in `audit_logs`.

## Where it is in the code

| Part | File |
| --- | --- |
| Counts and problems | `backend/app/Services/Admin/AppHealth.php` |
| List of users | `backend/app/Services/Admin/UserDirectory.php` |
| Suspending | `backend/app/Services/Admin/UserStatusService.php` |
| Spending of all users | `backend/app/Services/Admin/AllUserTotals.php` |
| One user's money | `backend/app/Services/Access/`, see [Privacy](privacy.md) |
| Who may open it | the `use-admin-screen` gate in `backend/app/Providers/AppServiceProvider.php` |
| Screen | `frontend/src/features/admin/` |
| Tables | `import_failures` (kept when a statement is retried or discarded), `access_grants` |

## Questions you may be asked

**Why can't the admin see everything?** A yearly total alone tells roughly what someone earns and saves. That is private unless the person agrees.
