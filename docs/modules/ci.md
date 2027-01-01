# Automatic checks (CI)

**In one sentence:** on every change, GitHub checks the code on a clean computer, and only code that passes becomes an image that could run on a server.

## Example

You change how budgets are added up and open a pull request. A few minutes later GitHub shows a red cross: one backend test expected ₹250.00 and got ₹25.00. You fix it, push again, and the cross becomes a green tick.

## How it works

CI means “continuous integration”: every change is checked at once, not weeks later.

```
backend:  lint ─► test ─────────┐
frontend: lint ─► test ─► build ┼─► docker: build ─► scan ─► push to the registry (main only)
scripts:  lint ─────────────────┘
```

1. **Lint** checks the style of the code and finds simple mistakes. It comes first because it takes seconds.
   The scripts for releases, these workflows and the AWS file are checked in the same way.
2. **Test** runs all tests. The backend uses a real MySQL, and the same PDF tools as the app.
3. **Build** checks the TypeScript types and makes the finished website.
4. **Docker** starts only when all of these passed. It builds the two images and scans them with Trivy, which knows the published security holes.
5. On `main`, the scanned images go to GitHub's registry. Each carries the number of its commit, so you always know which code is inside.

## Rules worth knowing

- It runs for every pull request, and for every push to `main`. A pull request never puts an image in the registry.
- A serious security hole stops the push, but only if an update exists that fixes it.
- The image in the registry is the one that was scanned. It is not built a second time.
- Only the Docker job may write to the registry. The jobs that run other people's packages can only read.
- Each action is fixed to an exact commit, not to a version name. In March 2026 attackers moved the version names of a well-known action to harmful code; an exact commit can't be moved.
- A new push to a pull request stops the older run.
- No real data and no real passwords are used. The password in the file belongs to a database that lives for a few minutes.

## Where it is in the code

| Part | File |
| --- | --- |
| The four jobs | `.github/workflows/ci.yml` |
| Recipes for the images | `backend/Dockerfile`, `frontend/Dockerfile`; see [Docker](docker.md) |
| Runs and their output | The **Actions** tab on GitHub |

## Questions you may be asked

**Why test on GitHub if I tested on my laptop?** Your laptop has things installed that a server doesn't. GitHub starts from nothing each time, so a forgotten package or file shows up.

**Does this put the app online?** Not by itself. It makes images that are ready for it; [Releases](releases.md) and [A server on AWS](aws.md) tell the rest.

**How do I run the same checks myself?** See “Check it” in the [README](../../README.md).
