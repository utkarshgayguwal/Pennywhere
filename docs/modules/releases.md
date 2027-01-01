# Releases

**In one sentence:** a new version starts next to the old one, a few visitors try it first, and everyone goes back by itself when it misbehaves.

## Example

Version 5 is online and is called **blue**. You release version 6:

1. Version 6 starts beside it, as **green**. Nobody sees it yet.
2. A script asks green a few questions: does the page open, does the API answer, does the database work?
3. One new visitor in ten now gets green. The script also sends 300 requests of its own.
4. 11 of 81 requests fail. Everyone goes back to blue within seconds. Green is stopped, and you see why in the output.

Had it gone well, everyone would have moved to green. Blue would have stayed ready, in case you changed your mind.

Starting two versions side by side is called **blue-green**. Trying the new one on a few visitors first is called a **canary**, after the birds that warned miners of bad air.

## How it works

```
                       ┌── blue:  website + API + worker ──┐
visitors ──► Caddy ────┤                                   ├──► MySQL
             (https)   └── green: website + API + worker ──┘
```

`release.sh` does these steps in order, and stops at the first problem:

1. Save a copy of the database on the server. The newest five are kept.
2. Try the changes to the database on empty tables. Stop if a column that exists is removed or changed, or if a new one must be filled in: the old version is still running and doesn't know about it.
3. Make the changes, and check that the **old** version still answers.
4. Start the new version, and test it directly. Its worker gets a small job and has to finish it.
5. Send it one new visitor in ten, for 5 minutes.
6. Judge, and go back if one of these is true:
   - More than 1% of all requests fail.
   - Visitors get 3 errors or more, and that is over 1% of their requests. The script's own requests are simple, so they can't show that, say, only the budgets are broken.
   - More than 5% take longer than 1.5 seconds.
   - There were fewer than 50 requests, so nothing is proved.
7. Send it everyone.

If the script is cut off, for example by a lost connection, it first sends everyone back. Only a computer that stops at once can prevent that. Then the next release starts by sending everyone back.

`rollback.sh` sends everyone back to the version before, at any time. It takes about a second.

## Rules worth knowing

- **Going back never undoes a change to the database.** So a release may only add tables and columns. Remove an old one in a later release, when no running version uses it any more. The script asks you to confirm that with `ALLOW_BREAKING=yes`.
- A visitor stays on one version during the canary, because the page of one version can't use the files of the other. A cookie takes care of that, with a new name for each release.
- Someone may keep a tab open during a release. When it asks for a file that is gone, the page loads itself again, at most once a minute.
- Each version has its own queue. The one exception: when a new version is sent back, the old one takes over the jobs that are left. A statement that was half read then fails, and the user can upload it again.
- Only one release can run at a time.
- One or two visitors may still get an error that stays unnoticed. The fewer visitors, the less a canary can prove.
- **Emails are thrown away until you fill in the `MAIL_` lines** in `deploy/app.env` on the server. Each release reminds you.
- The site listens on IPv4 only, so don't give the domain an IPv6 (AAAA) address. Docker would hide the address of those visitors, and they would share one limit for signing in.
- The passwords are made on the server by `init.sh` and stay there. The copies of the database are not encrypted, and stay there too.
- It is one server. If that computer stops, the app stops.

## The rehearsal

After each change on `main`, GitHub plays a whole release with throw-away data:

1. The version before this one goes online.
2. The new one replaces it, while visitors keep coming. None may see an error.
3. A browser registers, imports a made-up statement and finds the payments, at laptop and phone size.
4. Four versions that are **broken on purpose** are released. Each has to be stopped, and for the right reason: one fails now and then, one fails only for visitors who open their budgets, one has a worker that does nothing, and one renames a column.
5. The connection is lost in the middle of a release.
6. Going back by hand, again without an error for visitors.

To play it on your own computer, build the images and run it. It uses port 8090 and removes everything afterwards:

```sh
docker build -t pw-api:test backend
docker build -t pw-web:test frontend
deploy/rehearsal/rehearse.sh pw-api:test pw-web:test pw-api:test pw-web:test
```

## Where it is in the code

| Part | File |
| --- | --- |
| Release, and going back | `deploy/release.sh`, `deploy/rollback.sh` |
| The first questions to a new version | `deploy/smoke.sh`, `deploy/check-worker.php` |
| Splitting the visitors | `deploy/lib.sh`, `deploy/Caddyfile` |
| What runs on the server | `deploy/compose.yaml`, and `deploy/compose.slot.yaml` for one version |
| Preparing a server once | `deploy/init.sh` |
| Rehearsal | `deploy/rehearsal/`, `.github/workflows/release.yml` |
| Browser test | `frontend/e2e/`, `frontend/playwright.config.ts` |
| Reloading an old tab | `frontend/src/lib/newVersion.ts` |

## Questions you may be asked

**Why send our own requests?** With few visitors, one in ten may be nobody. Then an error rate says nothing.

**Why not Kubernetes?** It does the same for many servers, and needs more memory and care than one small server has.

**Is the app online now?** Only on days when there is a server. See [A server on AWS](aws.md).
