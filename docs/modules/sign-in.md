# Sign-in

**In one sentence:** you sign in with an email and a password, and from then on the server gives you only your own data.

## How it works

1. Anyone can create an account. The password needs at least 10 characters and is stored only as a hash, which can't be turned back into the password.
2. A new account gets its own copy of the starter categories and keyword rules, so you can change yours without touching anyone else's.
3. After sign-in, the browser holds a session cookie. JavaScript can't read it, so a harmful script can't steal it.
4. Every request that changes something also sends a second code (a CSRF token). Another website can't know it, so it can't act in your name.
5. “Sign out” ends the session on the server and clears everything the page had loaded.

## Who may see what

- There are two roles, **user** and **admin**. The website only ever creates users.
- The first admin is made in the terminal with `php artisan app:create-admin`. An admin keeps the user role for their own books.
- Every record carries the id of its owner. If you ask for someone else's record, the answer is “not found”, so you can't even learn that it exists.
- An admin sees no one's money, unless that person allows it. See [Privacy](privacy.md).

## Rules worth knowing

- Five tries a minute for one email from one place, and 30 a minute from one place in total. After that you have to wait.
- “Keep me signed in on this computer” keeps you signed in after the session ends. Without it, the session ends after two hours without use, unless `SESSION_LIFETIME` says otherwise.
- A suspended user is stopped on their next click, even when signed in, and reads at the next sign-in that the account is suspended. An [admin](admin.md) sets this.
- Password reset by email is not built, because no mail service is set up.

## Where it is in the code

| Part | File |
| --- | --- |
| Create an account | `backend/app/Services/Auth/RegistrationService.php` |
| Sign in and out | `backend/app/Services/Auth/SessionService.php` |
| Stop suspended users | `backend/app/Http/Middleware/EnsureUserIsActive.php` |
| Who owns a record | `backend/app/Policies/` |
| Screen | `frontend/src/features/auth/` |
| Tables | `users`, and the role tables of `spatie/laravel-permission` |

## Questions you may be asked

**Why cookies and not a token?** A token has to be kept where JavaScript can read it. The cookie can't be read, and the app and its server share one address, so a cookie is enough.

**How do you know one user can't see another's data?** It is checked on the server in two places: lists are limited to the owner, and every single record is checked by a policy. Tests try it with a second user.
