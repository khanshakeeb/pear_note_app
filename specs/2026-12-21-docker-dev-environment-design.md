# Docker development environment for pear_note_app

Date: 2026-12-21
Status: Implemented. Xdebug was added on 2026-12-26.

## Intent

pear_note_app is a CakePHP 5.3 notes app built in a YouTube tutorial series.
The Docker setup will itself be walked through on camera, so viewers build it
alongside the video. Afterwards, anyone who clones the repo should be able to
run the app with Docker as the only thing installed: no local PHP, Composer or
MariaDB.

## Goals

- Run the app on **PHP 8.2 with Apache**, with **MariaDB** next to it.
- **Composer runs inside the PHP container**, so viewers never install it.
- **Live editing:** the project folder is mounted into the container. Saving in
  the editor and refreshing the browser shows the change, with no restart or
  rebuild.
- **Persistent database:** data survives `docker compose down` and restarts.
- **phpMyAdmin** in the browser, for setting up and inspecting the database.
- Small and easy to explain: each file should fit in about a minute of video.
- Works on macOS (Intel and Apple Silicon), Windows (WSL2) and Linux.
- Pinned versions, so a viewer cloning months later gets what was on camera.

## Non-goals

- Production or deployment setup (no Nginx, TLS, image optimization).
- ~~Xdebug or step debugging.~~ Added on 2026-12-26, see "Step debugging
  with Xdebug" below.
- Fixing the CI workflow (`.github/workflows/ci.yml`). That's a separate task.

## Anti-goals

- Viewers having to install PHP, Composer or MariaDB locally.
- Committed secrets. Passwords and the salt must not be in git.
- Clever, hard-to-explain configuration (multi-stage builds, custom
  entrypoint scripts, shell magic) when a plain line would do.

## Constraints found in the project

- `composer.json` requires `php >=8.2` and CakePHP `^5.3`.
- The host has Docker 29.5 and no PHP or Composer.
- `config/app_local.php` is **committed** and currently holds DB credentials
  and the salt placeholder. It already reads `env('DATABASE_URL')`,
  `env('DATABASE_TEST_URL')`, `env('SECURITY_SALT')` and `env('DEBUG')`.
- Tests default to SQLite (`DATABASE_TEST_URL` falls back to
  `sqlite://127.0.0.1/tmp/tests.sqlite`).
- CakePHP's root `.htaccess` rewrites to `webroot/`, and `webroot/.htaccess`
  routes to `index.php`. Both need Apache's `mod_rewrite`.

## Approaches considered

| Option | Containers | Trade-off |
|---|---|---|
| **A. PHP 8.2 + Apache, plus MariaDB** (chosen) | 2 (+ phpMyAdmin) | Fewest files to explain. CakePHP's `.htaccess` works as-is. Less like production. |
| B. Nginx + PHP-FPM + MariaDB | 3 | Closer to production, but needs an extra container, an Nginx config file and an explanation of FastCGI. |
| C. `bin/cake server` + MariaDB | 2 | Simplest, but it's a single-request dev server that viewers would later have to replace. |

**Picked: A.** The user chose it as the easiest to teach and still a real web server.

## Design

### Files

```
pear_note_app/
├── docker/
│   ├── php/
│   │   ├── Dockerfile        # PHP 8.2 + Apache + extensions + Xdebug + Composer
│   │   └── php.ini           # dev settings (OPcache revalidation, errors on, Xdebug)
│   └── mariadb/
│       └── init/
│           └── 01-create-test-db.sh  # creates the test database on first start
├── docker-compose.yml        # app, db, phpmyadmin services + volume
├── .vscode/
│   ├── launch.json           # "Listen for Xdebug" debug config
│   └── extensions.json       # recommends the PHP Debug extension
├── .env.example              # committed template
└── .env                      # real values, git-ignored (copied from example)
```

### `app` service (PHP 8.2 + Apache)

- Built from `docker/php/Dockerfile`, based on `php:8.2-apache`, pinned to a
  specific 8.2 patch tag.
- PHP extensions: `intl`, `pdo_mysql` and `zip` (`mbstring` is already in the
  base image). Also `git` and `unzip` for Composer.
- Composer is copied from the official `composer:2` image
  (`COPY --from=composer:2 /usr/bin/composer /usr/bin/composer`). One line,
  easy to explain.
- Apache: `mod_rewrite` is enabled and `DocumentRoot` points at
  `/var/www/html/webroot`, so `config/` and `src/` are never web-reachable.
- The project folder is bind-mounted to `/var/www/html`, which gives live editing.
- `php.ini` for development: `opcache.validate_timestamps=1`,
  `opcache.revalidate_freq=0` (OPcache re-checks files on every request, so edits show
  immediately), `display_errors=On`, and a sensible `memory_limit`.
- Port: host **8765** → container 80, matching the README's existing
  `localhost:8765`.
- `depends_on` the `db` service with `condition: service_healthy`, so the app
  doesn't start before MariaDB accepts connections.

### Step debugging with Xdebug (added 2026-12-26)

VS Code only lets you place breakpoints in PHP files once a PHP debugger
extension is installed, and they only stop if Xdebug runs in the container.

- **Dockerfile:** `pecl install xdebug-3.5.3 && docker-php-ext-enable xdebug`
  (pinned).
- **php.ini:** `xdebug.mode=debug`, `xdebug.start_with_request=yes`,
  `xdebug.client_host=host.docker.internal`, `xdebug.client_port=9003`, and
  `xdebug.log_level=0` so requests stay quiet when no debugger is listening.
- **docker-compose.yml:** `extra_hosts: host.docker.internal:host-gateway` on
  `app`, so Linux resolves the host the way Docker Desktop already does.
- **VS Code:** install the **PHP Debug** extension (`xdebug.php-debug`, also
  recommended in `.vscode/extensions.json`). `.vscode/launch.json` has a
  "Listen for Xdebug" config on port 9003 that maps `/var/www/html` to
  `${workspaceFolder}`.
- **Use it:** Run and Debug → "Listen for Xdebug" → set a breakpoint → load a
  page or send a Postman request.
- Composer turns Xdebug off for itself (via `composer/xdebug-handler`), so
  Composer commands don't slow down.

### `db` service (MariaDB)

- `mariadb:11.4` (the current LTS), pinned.
- Credentials come from `.env` (`MARIADB_DATABASE`, `MARIADB_USER`,
  `MARIADB_PASSWORD`, `MARIADB_ROOT_PASSWORD`).
- **Persistence:** a named volume `db-data` is mounted at `/var/lib/mysql`. It
  survives `docker compose down`. Only `docker compose down -v` wipes it, and the
  README will warn about that.
- Healthcheck uses MariaDB's bundled `healthcheck.sh --connect --innodb_initialized`.
- Host port **3307** → 3306, so viewers can connect a GUI client (TablePlus,
  DBeaver) without clashing with a MySQL they may already run on 3306.
- A test database (`pear_note_app_test`) is created on first start by a
  small shell script, `01-create-test-db.sh`, mounted into `/docker-entrypoint-initdb.d/`, and the app user
  gets rights on it.

### `phpmyadmin` service

- Official `phpmyadmin:5.2` image, pinned.
- `PMA_HOST=db`, so it connects to the MariaDB container.
- Host port **8080** → 80. Open http://localhost:8080.
- No auto-login. You sign in with the app user from `.env`, or with `root`
  and `MARIADB_ROOT_PASSWORD` to create databases or users. This keeps
  credentials out of the page and shows viewers a real login.
- `depends_on` `db` with `condition: service_healthy`.
- Upload limit raised (`UPLOAD_LIMIT=64M`) so SQL imports work.

### Configuration and secrets

- `.env.example` is committed. `.env` is added to `.gitignore`.
- `docker-compose.yml` passes these to the app container:
  - `DATABASE_URL=mysql://user:pass@db/pear_note_app`
  - `DATABASE_TEST_URL=mysql://user:pass@db/pear_note_app_test`
  - `SECURITY_SALT`, `DEBUG=true`
- `config/app_local.php`: remove the hard-coded `username`, `password`,
  `database` and `host` values so only the `env()` URLs are used. It stays
  committed but holds no secrets.
- The DB host is the service name `db`, not `localhost`. This is worth a sentence
  on camera.

### File permissions

On Linux, files Apache writes into the mounted folder (`tmp/`, `logs/`) would
be owned by `www-data` and be awkward for the host user. The Dockerfile takes
`UID`/`GID` build args (default `1000`) and remaps `www-data` to them. It's a
no-op on Docker Desktop for macOS and Windows.

### Developer workflow (documented in README)

First run:

```bash
cp .env.example .env            # then set a salt and passwords
docker compose up -d --build
docker compose exec -u www-data app composer install
docker compose exec -u www-data app bin/cake migrations migrate
```

Open http://localhost:8765.

Every day:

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
| DB shell | `docker compose exec db mariadb -u pear -p pear_note_app` |
| Reset DB (destructive) | `docker compose down -v` |

Edit code → save → refresh the browser. A rebuild (`--build`) is only needed when
the `Dockerfile` or `php.ini` changes.

### Verification

- `docker compose up -d --build` succeeds on a clean clone.
- http://localhost:8765 shows the CakePHP welcome page with a green
  "connected to database" check.
- Editing a template shows on the next refresh, without a restart.
- Create a row, run `docker compose down && docker compose up -d`, and the row is still there.
- `composer test` runs against the MariaDB test database.
- http://localhost:8080 shows phpMyAdmin, and you can log in and see `pear_note_app`.

## Calls made by Claude (not discussed). Please check these.

1. **No Makefile.** Plain `docker compose` commands work everywhere, including
   Windows, and are what viewers will see in other tutorials. A Makefile could
   be added later as shorthand.
2. **`composer install` is a manual step, not automatic on startup.** It's
   clearer to teach, and it avoids a custom entrypoint script.
3. **`vendor/` lives in the mounted folder,** so the editor gets
   autocompletion for CakePHP classes.
4. **Tests use MariaDB** instead of SQLite, so they match the real database.
5. **Ports 8765 (app), 8080 (phpMyAdmin) and 3307 (DB).**
6. **MariaDB 11.4 LTS.**
7. **`app_local.php` stays committed** but becomes env-only, instead of being
   git-ignored. Viewers get a working config without an extra copy step.
8. **phpMyAdmin has no auto-login.** You sign in with the credentials from `.env`.

## Left to the builder

- Exact pinned patch tags at build time.
- Exact wording of comments in the Docker files. Keep them short and
  camera-friendly.
