# A server on AWS

**In one sentence:** one file builds the whole server on AWS, GitHub releases to it after your approval, and deleting one thing removes it all again.

## Example

1. You merge a change into `main`. CI checks it and makes the images.
2. The rehearsal passes, so the new version goes to **staging**, a copy of the site that nobody depends on.
3. A browser registers there, imports a made-up statement and finds the payments.
4. GitHub waits and asks you. You look at staging yourself and press **Approve**.
5. The same images go to **production**: one visitor in ten first, then everyone.

Did you notice a mistake later? Open **Actions**, choose **Roll back**, and everyone is back on the version before.

## How it works

```
GitHub ──(asks)──► AWS Systems Manager ──► one server
                                            ├── address 1 ► production: Caddy, two versions, MySQL
                                            └── address 2 ► staging:    Caddy, two versions, MySQL
```

- **CloudFormation** reads `infra/aws.yaml` and makes everything in it: a network, a firewall, the server, two internet addresses and the rights for GitHub. Together they are called a *stack*.
- **Systems Manager** starts a command on the server. So the server needs no open door for SSH.
- **OIDC** is how GitHub signs in. It proves which repository and which step is asking, and AWS lends it a key for an hour. No AWS key is stored on GitHub.
- **DuckDNS** gives two free names. Caddy gets the https certificates for them by itself.

## One day on AWS, step by step

Before you start: look at your plan and credits under **Billing** in the AWS console, and make a budget with an email alert.

1. **Names.** Sign in on duckdns.org and add two names, such as `pennywhere-app` and `pennywhere-staging`.
2. **Approval.** On GitHub, **Settings → Environments** must have `staging` and `production`, both only for the branch `main`, and `production` with you as the required reviewer. Do this before step 5: GitHub makes a missing environment by itself, without the approval.
3. **Server.** In the AWS console choose a region, such as Mumbai. Open **CloudFormation → Create stack → Upload a template file**, and choose `infra/aws.yaml`. Name it `pennywhere`, type both full names (`pennywhere-app.duckdns.org`), and tick the box about IAM. It takes a few minutes.
4. **Connect the names.** The tab **Outputs** shows two IP addresses. Paste each beside its name on duckdns.org. Leave the IPv6 field empty.
5. **Connect GitHub.** Copy the whole line `Step2Server`. Save it under **Settings → Secrets and variables → Actions → Variables** as `SERVER`. It holds no password, but it does show your AWS account number, also in the public output of the runs.
6. **Release.** Open **Actions → Release → Run workflow**. Approve production when it asks.

**After the day:** delete the variable `SERVER`, then delete the stack. Check that EC2 shows no server, disk or Elastic IP. The upload also left a storage bucket whose name starts with `cf-templates`; empty and delete it in S3.

## Rules worth knowing

- **Made-up data only.** Anyone can open the site and register. There is no privacy policy, and the copies of the database stay on the same server.
- Without the variable `SERVER`, a change on `main` stops after the rehearsal. So nothing turns red on days without a server.
- GitHub can't run any command it likes on the server. It can only ask for our script, with one exact version of the code. Staging and production have separate rights.
- The passwords are made on the server and never leave it. Deleting the stack deletes them and the data.
- Emails are thrown away, so nobody can reset a password there.
- It is one server. When it stops, both sites stop.

## Where it is in the code

| Part | File |
| --- | --- |
| Everything on AWS | `infra/aws.yaml` |
| Rehearsal, staging, approval, production | `.github/workflows/release.yml` |
| The button for going back | `.github/workflows/rollback.yml` |
| GitHub asks, and waits for the answer | `deploy/from-github.sh` |
| What the server does then | `deploy/on-server.sh`, which uses the scripts from [Releases](releases.md) |

## Questions you may be asked

**Why two addresses for one server?** Staging and production both want the normal ports for websites, 80 and 443. With an address each, they don't get in each other's way.

**Why is production not released by itself?** The browser test checks one path. A person sees the rest.

**What does a day cost?** The server, the disk and the two addresses each cost a little per hour. On an account with free credits they are taken from those. Look at **Billing** for your own account.
