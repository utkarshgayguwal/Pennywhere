# Docker, CI and CD: the whole plan

Written on 1 January 2027. `main` has Docker and the automatic checks (CI). Releasing to a server (CD) was built too, and then set aside until the app needs a server. All of it is kept on the branch **`feature/cicd`**. This file says what the plan was, what is finished, and how to continue.

## Where things stand

| Step | What | State |
| --- | --- | --- |
| 1 | Docker: `docker compose up` starts the whole app | **On `main`.** See [the guide](modules/docker.md) |
| 2 | CI: lint, tests, build, security scan, images in GitHub's registry | **On `main`.** See [the guide](modules/ci.md) |
| 3 | Release and rollback, with a rehearsal and a browser test | Built and tested on a laptop. On `feature/cicd` |
| 4 | One AWS server with staging, an approval and production | Built, and tested in a pretend server. **Never run on real AWS.** On `feature/cicd` |
| 5 | Protection of `main`, and small additions | Not started |

## The idea

```
CI   backend:  lint ─► test ─────────┐
                                     ├─► docker: build ─► scan ─► registry (main only)
     frontend: lint ─► test ─► build ┘

CD   rehearsal ─► staging ─► browser test ─► your approval ─► production: 10% ─► 100%, or back by itself
```

The image that was tested is the image that runs. It is built once, and named after its commit.

## What was decided, and why

| Question | Choice | Why |
| --- | --- | --- |
| How to release | Blue-green, then a 10% canary | The new version starts beside the old one. One new visitor in ten tries it first. Going back takes a second |
| Kubernetes? | No | It does the same for many servers, and needs more memory and care than one small server has |
| Where images live | GitHub's registry (GHCR) | Free, and next to the code |
| Server | One on AWS, made by one CloudFormation file | Deleting the stack removes everything again |
| How GitHub reaches it | OIDC and AWS Systems Manager | No stored AWS key and no SSH |
| Staging and production | On the same server, with an internet address each | Cheap, and they don't get in each other's way |
| Name and https | Two free DuckDNS names; Caddy gets the certificates | Nothing to buy |

## Step 3: how a release works

1. Save a copy of the database.
2. Try the database changes on empty tables. Stop if they remove or change a column that the running version uses.
3. Make the changes, and check that the old version still answers.
4. Start the new version, test it directly, and give its worker a small job.
5. Send it one new visitor in ten for 5 minutes, plus 300 requests of the script's own.
6. Go back if over 1% fail, if visitors get 3 errors or more (and over 1%), or if over 5% take longer than 1.5 seconds. Otherwise send it everyone.

The rehearsal plays this with throw-away data: a good release, four versions that are broken on purpose, a lost connection, and going back by hand.

**Traps this avoids**
- A visitor could get the page of one version and the files of the other. A cookie keeps each visitor on one version.
- Old code could get a job that new code made. Each version has its own queue.
- Going back never undoes a change to the database. So add columns first, and remove old ones in a later release.
- Few visitors prove little. So the script sends requests of its own, and judges the visitors' errors separately.

## Step 4: a day on AWS

The full steps are in `docs/modules/aws.md` on the branch. In short, Utkarsh does these:

1. Add two names on duckdns.org.
2. Check the credits in AWS Billing, and make a budget with an alert.
3. On GitHub, make the environments `staging` and `production`, only for `main`, with an approval for production.
4. Upload `infra/aws.yaml` in CloudFormation, and paste the two IP addresses into DuckDNS.
5. Save the line that the stack prints as the GitHub variable `SERVER`. Then start the workflow **Release**.
6. After the day, delete the variable, the stack and the `cf-templates` bucket in S3.

**Still to prove there:** real https certificates, GitHub signing in to AWS, and sending real emails.

**Before real users:** made-up data only until there is a price, a privacy policy, terms, a contact address and a way to delete an account. Copies of the database also need a place outside the server.

## Step 5: small additions

- Protect `main`: changes only through a pull request, and only when all checks pass. Turn on secret scanning with push protection.
- Dependabot for updates, gitleaks for secrets, and CodeQL for TypeScript (it can't read PHP).

## How to continue

The release files were on `main` once and were then removed. So a plain merge of `feature/cicd` would leave them out. Bring the removed files back first:

```sh
git switch main
git switch -c feature/release-again
# The three commits that removed the files, newest first.
git revert --no-edit $(git log --format=%h --grep='^revert: \(remove the browser test\|stop marking the requests\|remove the release scripts\)')
git merge feature/cicd
```

Expect conflicts in `docs/`, because this file and a few notes were added later. Keep both sides. Then:

1. Run `npm ci` in `frontend/`, and play the rehearsal as `docs/modules/releases.md` describes.
2. Check the fixed versions: GitHub actions, Caddy, MySQL, Ubuntu and the AWS server type. They are from January 2027.
3. Merge, and go on with step 4.
