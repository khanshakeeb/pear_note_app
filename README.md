# Pear Note App

A notes app built with [CakePHP](https://cakephp.org) 5 for a YouTube tutorial series.

## Running with Docker

You only need [Docker Desktop](https://www.docker.com/products/docker-desktop/)
(or Docker Engine on Linux). PHP, Composer and MariaDB all run in containers.

### Access the environment

Once the containers are running (see [First run](#first-run)):

| What | URL / address | Login (defaults from `.env.example`) |
|---|---|---|
| **App** (PHP 8.2 + Apache) | http://localhost:8765 | none |
| **phpMyAdmin** | http://localhost:8080 | user `pear` / password `secret`, or `root` / `rootsecret` |
| **MariaDB 11.4** from a desktop client (TablePlus, DBeaver, …) | host `localhost`, port `3307` | same as phpMyAdmin |
| **MariaDB** from inside the app container | host `db`, port `3306` | used automatically via `DATABASE_URL` |

Databases: `pear_note_app` for the app, `pear_note_app_test` for the test suite.
If you changed the values in `.env`, use yours instead.

### What's in the Docker setup

```
docker-compose.yml               # the 3 services: app, db, phpmyadmin
.env.example                     # template: copy to .env (git-ignored) for passwords, salt, user IDs
docker/
├── php/
│   ├── Dockerfile               # PHP 8.2 + Apache + extensions + Xdebug + Composer
│   └── php.ini                  # dev settings: show errors, pick up edits instantly, Xdebug
└── mariadb/
    └── init/
        └── 01-create-test-db.sh # runs once on first start: creates the test DB
```

### First run

```bash
cp .env.example .env                      # then set a salt and passwords
# Linux only: run Apache as your user so you own the files it creates
# echo "HOST_UID=$(id -u)" >> .env && echo "HOST_GID=$(id -g)" >> .env
docker compose up -d --build
docker compose exec -u www-data app composer install  # answer Y if asked about folder permissions
docker compose exec -u www-data app bin/cake migrations migrate
```

Open http://localhost:8765. The welcome page should say
*"CakePHP is able to connect to the database."*

### phpMyAdmin login

Open http://localhost:8080 and sign in with one of these (defaults from `.env.example`):

| Account | Username | Password | Use it for |
|---|---|---|---|
| App user | `pear` | `secret` | Everyday work on `pear_note_app` and `pear_note_app_test` |
| Root | `root` | `rootsecret` | Creating databases and users, changing permissions |

These come from `MARIADB_USER`, `MARIADB_PASSWORD` and `MARIADB_ROOT_PASSWORD` in your `.env`.
If you changed them there, use your values.

> These are development-only passwords. Change them in `.env` before the first
> `docker compose up` if you want different ones.

`-u www-data` runs commands as the same user as Apache, so files that Composer and
`bake` create belong to you, not to root. Use plain `docker compose exec app bash`
only when you need root.

### Every day

| Task | Command |
|---|---|
| Start / stop | `docker compose up -d` / `docker compose down` |
| Logs | `docker compose logs -f app` |
| Shell in PHP container | `docker compose exec app bash` |
| Composer | `docker compose exec -u www-data app composer require …` |
| Bake / cake commands | `docker compose exec -u www-data app bin/cake bake …` |
| Tests | `docker compose exec -u www-data app composer test` |
| Code style | `docker compose exec -u www-data app composer cs-check` / `cs-fix` |
| phpMyAdmin | http://localhost:8080 |
| DB shell | `docker compose exec db mariadb -u pear -p pear_note_app` (your `MARIADB_USER` / `MARIADB_DATABASE`) |
| Reset DB (**deletes all data**) | `docker compose down -v` |

Edit code, save, refresh the browser. No restart needed.
Rebuild (`docker compose up -d --build`) only after changing files in `docker/php/`
or `HOST_UID`/`HOST_GID` in `.env`.

Your database is stored in the `db-data` volume and survives `docker compose down`.
Only `docker compose down -v` deletes it.

### Log in to the API

Everything under `/api` needs a token, except signup and login.

```bash
# 1. Create an account
curl -X POST http://localhost:8765/api/signup -H 'Content-Type: application/json' \
  -d '{"name":"Alice","email":"alice@example.com","password":"secret123"}'

# 2. Log in and copy the token from the response. It works for 1 hour.
curl -X POST http://localhost:8765/api/login -H 'Content-Type: application/json' \
  -d '{"email":"alice@example.com","password":"secret123"}'

# 3. Send the token with every request
curl http://localhost:8765/api/notes -H 'Authorization: Bearer <token>'
```

You can only see and change your own data. Someone else's note gives a 404, as if it
doesn't exist.

### Try the API with Postman

1. In [Postman](https://www.postman.com/downloads/), click **Import** and choose
   `postman/pear_note_app.postman_collection.json`.
2. Send **Auth > Sign up**, then **Auth > Log in**. The token is saved for you, and
   every other request sends it.
3. Try the rest. Create a notebook before a note, and a note before a file.

To see that users can't reach each other's notes:

1. Create a note as Alice.
2. Change the `email` variable to `bob@example.com`, then sign up and log in again.
3. Send **Notes > View note**. It still asks for Alice's note, so Bob gets a 404.

### Debug with VS Code

Xdebug runs in the app container, so you can pause the code and look at the variables.

1. Open the project in VS Code and install the **PHP Debug** extension
   (`xdebug.php-debug`). VS Code suggests it for you.
2. Click to the left of a line number to set a breakpoint, for example inside `login()`
   in `src/Controller/AuthController.php`.
3. Open **Run and Debug**, choose **Listen for Xdebug** and start it.
4. Load a page or send a request from Postman. VS Code stops at your breakpoint.

If you set up the project before Xdebug was added, run `docker compose up -d --build` once.

### Troubleshooting

| Problem | Fix |
|---|---|
| `port is already allocated` on `up` | Something else uses 8765, 8080 or 3307. Stop it, or change the left-hand port in `docker-compose.yml` (e.g. `"8766:80"`). |
| Welcome page says it can't connect to the database | Run `docker compose ps` and wait until `db` shows `healthy`. Check the passwords in `.env` use letters and numbers only. |
| Tests fail with an unknown `pear_note_app_test` database | The test DB is only created on a brand-new volume. Run `docker compose down -v && docker compose up -d` once (this deletes your data). |
| Changed `.env` passwords but the database login fails | MariaDB keeps the passwords it was first created with. Change them in phpMyAdmin, or reset with `docker compose down -v`. |
| Login gives a 500 error: `Provided key is too short` | `SECURITY_SALT` in `.env` needs at least 32 characters. Make one with `openssl rand -hex 32`, then run `docker compose up -d`. |
| API login says `Invalid email or password.` for a user you made before login was added | That password was saved as plain text, so it can't be checked. Delete the user in phpMyAdmin (this also deletes their notes) and sign up again. |
| VS Code doesn't stop at a breakpoint | Check that **Listen for Xdebug** is running and that nothing else uses port 9003. Then check that `docker compose exec app php -v` mentions Xdebug. If it doesn't, run `docker compose up -d --build`. |
| Linux: permission errors in `tmp/` or `logs/` | Set `HOST_UID`/`HOST_GID` in `.env` (see First run), then `docker compose up -d --build`. |

## Layout

The app skeleton uses [Milligram](https://milligram.io/) (v1.3) minimalist CSS
framework by default. You can, however, replace it with any other library or
custom styles.
