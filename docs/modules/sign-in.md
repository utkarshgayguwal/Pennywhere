# Sign-in

**In one sentence:** you sign in with an email and a password, or with a passkey, and from then on the server gives you only your own data.

## How it works

1. Anyone can create an account. The password needs at least 10 characters and is stored only as a hash, which can't be turned back into the password.
2. A new account gets its own copy of the starter categories and keyword rules, so you can change yours without touching anyone else's.
3. After sign-in, the browser holds a session cookie. JavaScript can't read it, so a harmful script can't steal it.
4. Every request that changes something also sends a second code (a CSRF token). Another website can't know it, so it can't act in your name.
5. “Sign out” ends the session on the server and clears everything the page had loaded.

## Passkeys

A passkey lets you sign in with your fingerprint, your face or the PIN of your device, without typing anything.

**Example:** you add a passkey on your laptop and call it “Work laptop”. Next time you press “Sign in with a passkey”, touch the fingerprint reader, and you are in.

1. Your device makes a pair of keys. The private one stays with the device, or with its password manager. The app gets only the public one.
2. To sign in, the server sends a random question. Your device signs it with the private key, and the server checks the signature with the public one. Each question works once.
3. The passkey belongs to the website's address. A copy of the site at another address gets nothing from it.

You add, rename and remove them under **Passkeys** in the settings. Your password keeps working beside them.

## Forgotten password

**Example:** you forget your password. You press “Forgot your password?”, type your email, open the link that arrives, and choose a new password.

1. The app gives the same answer whether or not the email has an account. So nobody can use this page to find out who uses the app.
2. The link holds a long random code. The database keeps only a hash of it. The link works once, for 60 minutes.
3. The new password signs you out on every device. If someone else had got in, they are out too. It also disconnects your [AI apps](ai-apps.md). Your passkeys stay.

## Confirming your email

After you register, the app sends a link to your address. Opening it shows that the address is yours and has no typing mistake. The link works for 24 hours, also on a device where you are not signed in.

Until then, a note at the top of every screen offers a new link. Nothing is blocked. “Later” hides the note until you load the app again.

## Who may see what

- There are two roles, **user** and **admin**. The website only ever creates users.
- The first admin is made in the terminal with `php artisan app:create-admin`. An admin keeps the user role for their own books.
- Every record carries the id of its owner. If you ask for someone else's record, the answer is “not found”, so you can't even learn that it exists.
- An admin sees no one's money, unless that person allows it. See [Privacy](privacy.md).

## Rules worth knowing

- Five tries a minute for one email from one place, and 30 a minute from one place in total. After that you have to wait.
- “Keep me signed in on this device” keeps you signed in after the session ends. Without it, the session ends after two hours without use, unless `SESSION_LIFETIME` says otherwise.
- Adding a passkey asks for your password, five tries a minute. Otherwise, anyone at your unlocked computer could give themselves a way in for good.
- Removing a passkey in the app stops it at once. Your device may keep offering it until you delete it there too.
- The [desktop app](desktop-app.md) has no passkeys.
- Passkeys need an address with https. `localhost` also works, but an address made of numbers, such as `192.168.1.5`, does not. If the app moves to another domain, every passkey has to be added again.
- A suspended user is stopped on their next click, even when signed in, and reads at the next sign-in that the account is suspended. An [admin](admin.md) sets this.
- One email address gets at most five links for a new password an hour, wherever they are asked from, and one a minute. You can ask for five confirmation links an hour.
- Resetting the password also confirms the email, because the link reached it.
- A suspended user can choose a new password, but still can't sign in.
- The emails don't contain your name. Anyone can register with someone else's address, and could otherwise have their own text sent there.
- An email is tried three times. Without mail settings, it is written to the log file instead. The [README](../../README.md#send-emails-with-gmail) shows how to set up Gmail.
- You can't change your email address in the app yet.

## Where it is in the code

| Part | File |
| --- | --- |
| Create an account | `backend/app/Services/Auth/RegistrationService.php` |
| Sign in and out | `backend/app/Services/Auth/SessionService.php` |
| Passkeys | `backend/app/Services/Auth/PasskeyService.php`, with the package `laravel/passkeys` |
| The address passkeys belong to | `backend/config/passkeys.php`, from `FRONTEND_URL` |
| Passkeys in the browser | `frontend/src/features/passkeys/`, with the package `@simplewebauthn/browser` |
| Reset a password | `backend/app/Services/Auth/PasswordResetService.php`, with Laravel's password broker |
| Look for the account and send the link | `backend/app/Jobs/SendPasswordResetJob.php` |
| Confirm an email | `backend/app/Http/Controllers/Api/EmailController.php` |
| The two emails | `backend/app/Notifications/Auth/`, with their layout in `backend/resources/views/mail/` |
| Stop suspended users | `backend/app/Http/Middleware/EnsureUserIsActive.php` |
| Who owns a record | `backend/app/Policies/` |
| Screen | `frontend/src/features/auth/` |
| Tables | `users`, `password_reset_tokens`, `sessions`, `passkeys`, and the role tables of `spatie/laravel-permission` |

## Questions you may be asked

**Does the app get my fingerprint?** No. Your device checks it and only tells the app that it was you.

**What if I lose the device?** Sign in with your password and remove its passkey.

**Can someone take my account with “Forgot your password?”** Only if they can read your emails. Without the link, nothing changes.

**Why am I not asked to confirm before I can start?** A mail service that is down would then lock out everyone who is new. The address matters only for getting back in.

**Why cookies and not a token?** A token has to be kept where JavaScript can read it. The cookie can't be read, and the app and its server share one address, so a cookie is enough.

**How do you know one user can't see another's data?** It is checked on the server in two places: lists are limited to the owner, and every single record is checked by a policy. Tests try it with a second user.
