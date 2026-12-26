# Admin

**In one sentence:** an admin sees who uses the app and whether statements can be read, but nobody's money.

## What the screen shows

- **Users:** name, email, join date, last sign-in, number of accounts and statements, problems and status.
- **App health** over the last 30 days: new and active users, statements that could not be read, and how each bank is doing.
- **Stuck statements:** still being read after 5 minutes. This usually means that the background worker isn't running.
- **Latest problems:** the reason a statement failed, with every digit removed, because a reason could hold part of an account number.

## What it never shows

Amounts, transactions, categories, account numbers, UPI IDs and passwords. The server doesn't send them, so this doesn't depend on the page hiding them.

## How it works

1. The first admin is made in the terminal: `php artisan app:create-admin`.
2. The menu shows “Admin” only to admins. The server checks the role again on every request, so knowing the address doesn't help.

## Rules worth knowing

- An admin can't sign in as someone else, and can't close or reopen anyone's month.
- Not built yet: seeing one user's totals **with that user's permission**, for a limited time and with a log. The plan is in [access and privacy](../access-and-privacy.md).
- Not built yet: suspending a user from this screen.

## Where it is in the code

| Part | File |
| --- | --- |
| Counts and problems | `backend/app/Services/Admin/AppHealth.php` |
| List of users | `backend/app/Services/Admin/UserDirectory.php` |
| Who may open it | the `use-admin-screen` gate in `backend/app/Providers/AppServiceProvider.php` |
| Screen | `frontend/src/features/admin/` |
| Table | `import_failures`. Kept when a statement is retried or discarded |

## Questions you may be asked

**Why can't the admin see everything?** A yearly total alone tells roughly what someone earns and saves. That is private unless the person agrees.
