# Docker

**In one sentence:** one command starts the whole app, each part in its own box, without installing PHP, MySQL or Node on the computer.

## Example

You get a new laptop. You install Docker, download the project and type:

```sh
docker compose up
```

The first start takes a while, because Docker downloads what it needs. Then you open http://localhost:5173 and create an account. When you change a file, the page shows it, just as without Docker.

## How it works

A box is called a **container**. It is made from an **image**, which is like an installer with everything inside. `docker compose up` starts these:

| Container | What it does |
| --- | --- |
| `db` | MySQL, with a database of its own |
| `folders` | Makes two empty folders as you, not as the administrator. Then it stops |
| `setup` | Installs the PHP packages, adds new tables, and adds the roles and banks. Then it stops |
| `api` | The API, on port 8000 |
| `worker` | Reads statements and sends emails |
| `frontend` | The website, on port 5173 |

You will use these most:

| You want to | Type |
| --- | --- |
| Start | `docker compose up`, or `docker compose up -d` to get your terminal back |
| Stop | `Ctrl+C`, or `docker compose down` |
| See what a part says | `docker compose logs worker` |
| Run an artisan command | `docker compose exec api php artisan app:create-admin` |
| Run the backend tests | `docker compose exec -e DB_DATABASE=expense_tracker_test api php artisan test` |
| Build again after a Dockerfile changed | `docker compose up --build` |

## Rules worth knowing

- **Your real data is not in there.** The database in Docker starts empty and is separate from the `expense_tracker` database on your computer. It stays when you stop the containers.
- `docker compose down -v` also deletes the database in Docker. The `-v` is the dangerous part.
- Docker and the two terminals use the same ports, so stop one before you start the other. Or choose other ports: `APP_PORT=5190 API_PORT=8010 docker compose up`.
- Only your own computer can open the app. Other devices on the Wi-Fi can't.
- The tests wipe their database on each run. They refuse to start on one without `_test` in its name.
- Settings such as Gmail still come from `backend/.env`. Without that file, `setup` makes one. The database settings in it are not used in Docker.
- The packages live in Docker, apart from those on your computer.
- The containers that touch your files run as user 1000, which is the first user on most Linux computers. MySQL runs as its own user.

**To bring your real data along** (optional), copy it straight from one MySQL into the other:

```sh
mysqldump -u root -p expense_tracker | docker compose exec -T db mysql -upennywhere -ponly-on-this-computer pennywhere
```

It asks for your own MySQL password. This replaces what is in the Docker database. Keep the same `APP_KEY`, or saved account numbers can't be read. Don't save the copy as a file in the project: it is not encrypted, and the repository is public.

## The images for a server

The same two Dockerfiles also build small images for a server:

- `backend`: PHP with the app inside. The API, the worker and the migrations all use this one image.
- `frontend`: the finished website and the web server nginx. It passes requests for the API on to PHP, so the browser only sees one address and sign-in cookies work.

Neither runs as the administrator, and neither contains a `.env` file, a statement or the tools for testing.

A server has to give the `backend` image these settings:

| Setting | Value |
| --- | --- |
| `APP_KEY` | A key of its own, which never changes. `php artisan key:generate --show` prints one |
| `APP_URL`, `FRONTEND_URL` | The https address of the site |
| `SANCTUM_STATEFUL_DOMAINS` | The same address without `https://` |
| `SESSION_SECURE_COOKIE` | `true`, so the sign-in cookie only travels over https |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The database |
| `MAIL_MAILER` and the other `MAIL_` settings | The mail service. Without them, emails go to the log, **with working links to reset a password** |

Two things the web server takes care of:

- **Who is asking.** The sign-in limits count tries per address, so a visitor must not be able to make one up. PHP gets the address that really connected. When another web server stands in front, for https, a small file in `/etc/nginx/in-front/` names it. Only then does nginx believe the address which that server passes on.
- **No secrets in the log.** A link that resets a password carries its secret after the `?`. The access log leaves that part out. nginx's error log can't, so only the worst errors are written there. If PHP can't be reached, you see a 502 or 504 in the access log.

## Where it is in the code

| Part | File |
| --- | --- |
| What starts with `docker compose up` | `compose.yaml` |
| Recipe for the PHP image | `backend/Dockerfile` |
| Recipe for the website image | `frontend/Dockerfile` |
| PHP settings, `setup`, and the start of a server container | `backend/docker/` |
| Web server | `frontend/docker/nginx.conf` |
| What never goes into an image | `.dockerignore` in both folders |

## Questions you may be asked

**What goes wrong if an address can be made up?** After 5 wrong passwords the app makes you wait. Someone who sends a new made-up address with every try would never reach 5, and could guess for ever.

**Do I have to use Docker?** No. The two terminals still work. Docker uses more memory, but it is closer to a server.

**Does the desktop app use this?** No. It has its own way to start the same code.
