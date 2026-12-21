# Docker Development Environment Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Run pear_note_app with `docker compose up`, using PHP 8.2 + Apache, MariaDB with a persistent volume, and phpMyAdmin. The project folder is mounted for live editing, and Composer runs inside the container.

**Architecture:** Three Compose services: `app` (custom image from `php:8.2-apache`), `db` (`mariadb:11.4`) and `phpmyadmin` (`phpmyadmin:5.2`). Secrets live in a git-ignored root `.env` that Compose reads, and they reach CakePHP as `DATABASE_URL` / `DATABASE_TEST_URL` / `SECURITY_SALT`.

**Tech Stack:** Docker Compose, PHP 8.2, Apache 2.4, MariaDB 11.4 LTS, phpMyAdmin 5.2, Composer 2, CakePHP 5.3.

**Spec:** `specs/2026-12-21-docker-dev-environment-design.md`

## Global Constraints

- PHP **8.2** (image `php:8.2-apache`, pinned to the newest 8.2.x patch tag at build time, e.g. `php:8.2.NN-apache`).
- MariaDB **11.4** (`mariadb:11.4`, pinned to its newest patch tag). phpMyAdmin **5.2** (`phpmyadmin:5.2`, pinned to its newest patch tag).
- Host ports: app **8765**, phpMyAdmin **8080**, MariaDB **3307** (→ 3306).
- DB host inside Docker is the service name **`db`**.
- Named volume **`db-data`** at `/var/lib/mysql`.
- No secrets in git: `.env` is git-ignored, `.env.example` is committed.
- Every file must be short and commented in plain, camera-friendly language. No multi-stage builds, no custom entrypoint scripts.
- Viewers need only Docker. Every PHP/Composer/cake command runs via `docker compose exec app …`.

## Review Focus

1. **macOS host IDs (UID 501, GID 20).** GID 20 already exists in Debian (`dialout`), so a plain `groupmod -g 20` fails the build. The remap must use `usermod -o` / `groupmod -o`. Test: build with `--build-arg GID=20 --build-arg UID=501` succeeds (Task 2).
2. **`composer install` rewrites the committed `app_local.php`.** CakePHP's `Installer::setSecuritySalt` replaces the `__SALT__` token, leaving every viewer with a dirty git tree. Remove the token. Test: `git status --porcelain config/` is empty after `composer install` (Task 3).
3. **Passwords with URL-special characters** (`@ : / # ?`) break `DATABASE_URL`. `.env.example` must say "letters and numbers only" next to each password (Task 1).
4. **First start with an empty volume:** the app container must not hit MariaDB before it's ready, and the test database must exist. Test: `docker compose down -v && docker compose up -d`, then the welcome page shows the DB connected (Task 3).
5. **Edits not appearing because of OPcache.** Test: change a template, `curl`, and see the new text without a restart (Task 3).

---

### Task 1: Secrets and config

**Files:**
- Create: `.env.example`
- Modify: `.gitignore` (add `/.env`)
- Modify: `config/app_local.php` (env-only Datasources and salt)

**Interfaces:**
- Produces, as `.env` variable names used by every later task: `MARIADB_DATABASE`, `MARIADB_USER`, `MARIADB_PASSWORD`, `MARIADB_ROOT_PASSWORD`, `SECURITY_SALT`, `HOST_UID`, `HOST_GID`.
- Produces, as env vars CakePHP reads: `DATABASE_URL`, `DATABASE_TEST_URL`, `SECURITY_SALT`, `DEBUG`.

- [ ] **Step 1: Create `.env.example`** with defaults `MARIADB_DATABASE=pear_note_app`, `MARIADB_USER=pear`, `MARIADB_PASSWORD=secret`, `MARIADB_ROOT_PASSWORD=rootsecret`, `SECURITY_SALT=change-me-to-a-long-random-string`, `HOST_UID=1000`, `HOST_GID=1000`. Add a comment above the passwords: "letters and numbers only, they go into a URL". Add a comment for the salt with the command to generate one: `openssl rand -hex 32`. Add a comment for the IDs: "on Linux set to the output of `id -u` / `id -g`; ignored on Mac/Windows".
- [ ] **Step 2: Add `/.env` to `.gitignore`.**
- [ ] **Step 3: Edit `config/app_local.php`.**
  - In `Datasources.default` and `Datasources.test`, delete the `host`, `username`, `password` and `database` keys and keep only `'url' => env('DATABASE_URL', null)` / `env('DATABASE_TEST_URL', 'sqlite://127.0.0.1/tmp/tests.sqlite')`.
  - Change the salt to `'salt' => env('SECURITY_SALT')` (no `'__SALT__'` default; see Review Focus 2).
- [ ] **Step 4: Verify**
  - Run `cp .env.example .env && git check-ignore .env`. Expected: prints `.env`.
  - Run `grep -nE "username|password|__SALT__" config/app_local.php`. Expected: matches only inside `EmailTransport` (null values), none in `Datasources` or `Security`.
- [ ] **Step 5: Commit**
  ```bash
  git add .env.example .gitignore config/app_local.php
  git commit -m "chore: move DB credentials and salt to .env"
  ```

### Task 2: PHP 8.2 + Apache image

**Files:**
- Create: `docker/php/Dockerfile`
- Create: `docker/php/php.ini`

**Interfaces:**
- Produces: an image with PHP 8.2, Apache serving `/var/www/html/webroot` on port 80, `mod_rewrite` on, extensions `intl pdo_mysql zip`, `/usr/bin/composer`, and `www-data` remapped to build args `UID` / `GID` (default `1000`).
- Build context is `./docker/php`, so no `.dockerignore` is needed. This is a deviation from the spec's file list: one fewer file to explain.

- [ ] **Step 1: Write `docker/php/Dockerfile`.**
  - `FROM php:8.2.NN-apache` (newest patch; check with `docker pull php:8.2-apache && docker run --rm php:8.2-apache php -r 'echo PHP_VERSION;'`).
  - `apt-get install` `git unzip libicu-dev libzip-dev`, then `docker-php-ext-install intl pdo_mysql zip`.
  - `COPY --from=composer:2 /usr/bin/composer /usr/bin/composer`.
  - `ENV APACHE_DOCUMENT_ROOT=/var/www/html/webroot`, then the `sed` pattern from the official image's docs to swap `/var/www/html` → `${APACHE_DOCUMENT_ROOT}` in `sites-available/*.conf`. Run `a2enmod rewrite`.
  - `ARG UID=1000` / `ARG GID=1000`, then `groupmod -o -g ${GID} www-data && usermod -o -u ${UID} www-data`.
  - `COPY php.ini /usr/local/etc/php/conf.d/zz-dev.ini`.
  - `WORKDIR /var/www/html`.
  - One short comment per block.
- [ ] **Step 2: Write `docker/php/php.ini`**: `display_errors=On`, `error_reporting=E_ALL`, `memory_limit=512M`, `opcache.enable=1`, `opcache.validate_timestamps=1`, `opcache.revalidate_freq=0`, `upload_max_filesize=64M`, `post_max_size=64M`.
- [ ] **Step 3: Verify the build with macOS IDs** (Review Focus 1)
  - Run `docker build --build-arg UID=501 --build-arg GID=20 -t pear-php-test docker/php`. Expected: build succeeds.
- [ ] **Step 4: Verify the image contents**
  - Run `docker run --rm pear-php-test sh -c 'php -v | head -1; php -m | grep -E "^(intl|pdo_mysql|zip|mbstring)$"; composer --version; apache2ctl -M 2>/dev/null | grep rewrite; grep -h DocumentRoot /etc/apache2/sites-available/000-default.conf; id www-data'`.
  - Expected: `PHP 8.2.x`, all four extensions listed, `Composer version 2.x`, `rewrite_module`, `DocumentRoot /var/www/html/webroot`, `uid=501 … gid=20`.
  - Then `docker rmi pear-php-test`.
- [ ] **Step 5: Commit**
  ```bash
  git add docker/php
  git commit -m "feat: add PHP 8.2 Apache image with Composer"
  ```

### Task 3: Compose with app + MariaDB (live editing, persistence)

**Files:**
- Create: `docker-compose.yml`
- Create: `docker/mariadb/init/01-create-test-db.sh`

**Interfaces:**
- Consumes: the Task 1 `.env` names and the Task 2 Dockerfile/build args.
- Produces: services `app` and `db`, volume `db-data`, test DB named `${MARIADB_DATABASE}_test`.

- [ ] **Step 1: Write `docker-compose.yml`** (no top-level `version:` key).
  - **`db`:**
    - `image: mariadb:11.4.NN` and `environment` with the four `MARIADB_*` vars from `.env`.
    - `ports: "3307:3306"`.
    - `volumes:` `db-data:/var/lib/mysql` and `./docker/mariadb/init:/docker-entrypoint-initdb.d:ro`.
    - `healthcheck: test: ["CMD", "healthcheck.sh", "--connect", "--innodb_initialized"]`, with `interval: 5s`, `retries: 10`.
  - **`app`:**
    - `build: { context: ./docker/php, args: { UID: ${HOST_UID:-1000}, GID: ${HOST_GID:-1000} } }`.
    - `ports: "8765:80"` and `volumes: .:/var/www/html`.
    - `environment`:
      - `DEBUG: "true"`
      - `SECURITY_SALT`
      - `DATABASE_URL: mysql://${MARIADB_USER}:${MARIADB_PASSWORD}@db/${MARIADB_DATABASE}`
      - `DATABASE_TEST_URL: mysql://${MARIADB_USER}:${MARIADB_PASSWORD}@db/${MARIADB_DATABASE}_test`
    - `depends_on: db: condition: service_healthy`.
  - **`volumes: db-data:`**
- [ ] **Step 2: Write `docker/mariadb/init/01-create-test-db.sh`.** A shell script, not plain SQL, so it can use the user and DB names from `.env`: one `mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS \`${MARIADB_DATABASE}_test\`; GRANT ALL ON \`${MARIADB_DATABASE}_test\`.* TO '${MARIADB_USER}'@'%';"`. Make it executable (`chmod +x`). It runs only when the volume is empty.
- [ ] **Step 3: Start from a clean state** (Review Focus 4)
  - Run `docker compose down -v; docker compose up -d --build && docker compose ps`. Expected: `db` is `healthy` and `app` is `running`.
- [ ] **Step 4: Install dependencies and check the committed config is untouched** (Review Focus 2)
  - Run `docker compose exec app composer install --no-interaction && git status --porcelain config/`. Expected: install succeeds and git prints nothing.
- [ ] **Step 5: Verify the welcome page and DB connection**
  - Run `curl -s localhost:8765 | grep -o "CakePHP is able to connect to the database."`. Expected: that sentence is printed.
- [ ] **Step 6: Verify live editing** (Review Focus 5)
  - Append `<!-- live-edit-check -->` to `templates/Pages/home.php`, then run `curl -s localhost:8765 | grep -c live-edit-check`. Expected: `1`, with no restart.
  - Revert the edit with `git checkout templates/Pages/home.php`.
- [ ] **Step 7: Verify persistence**
  - Run:
    ```bash
    docker compose exec db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" -e "CREATE TABLE persist_check (id INT); INSERT INTO persist_check VALUES (42);"'
    docker compose down && docker compose up -d
    ```
  - After `db` is healthy, run `SELECT id FROM persist_check` the same way. Expected: `42`.
  - Then drop the table.
- [ ] **Step 8: Verify the test DB exists**
  - Run `docker compose exec db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -e "SHOW DATABASES"'`. Expected: lists `pear_note_app` and `pear_note_app_test`.
- [ ] **Step 9: Commit**
  ```bash
  git add docker-compose.yml docker/mariadb
  git commit -m "feat: add docker compose with app and MariaDB"
  ```

### Task 4: phpMyAdmin

**Files:**
- Modify: `docker-compose.yml` (add the `phpmyadmin` service)

**Interfaces:**
- Consumes: the `db` service and its healthcheck from Task 3.

- [ ] **Step 1: Add the `phpmyadmin` service**:
  - `image: phpmyadmin:5.2.NN`
  - `ports: "8080:80"`
  - `environment: { PMA_HOST: db, UPLOAD_LIMIT: 64M }`
  - `depends_on: db: condition: service_healthy`
  - No `PMA_USER` / `PMA_PASSWORD`, so there's no auto-login.
- [ ] **Step 2: Verify**
  - Run `docker compose up -d && curl -s -o /dev/null -w "%{http_code}" localhost:8080`. Expected: `200`.
  - Run `curl -s localhost:8080 | grep -o 'name="pma_username"'`. Expected: the login form is present.
- [ ] **Step 3: Verify login** (manual, in a browser)
  - Open http://localhost:8080 and log in as `pear` / `secret`. Expected: `pear_note_app` and `pear_note_app_test` are listed.
- [ ] **Step 4: Commit**
  ```bash
  git add docker-compose.yml
  git commit -m "feat: add phpMyAdmin service"
  ```

### Task 5: Tests on MariaDB + README workflow

**Files:**
- Modify: `README.md` (replace the skeleton Installation/Configuration sections with a "Running with Docker" section)

**Interfaces:**
- Consumes: everything above. The README commands must match the service names `app`, `db` and `phpmyadmin`, and the ports 8765 / 8080 / 3307.

- [ ] **Step 1: Verify the test suite runs against MariaDB**
  - Run `docker compose exec app composer test`. Expected: PHPUnit passes. These are the skeleton's `ApplicationTest` and `PagesControllerTest`.
  - Run `docker compose exec app php -r 'echo getenv("DATABASE_TEST_URL");'`. Expected: starts with `mysql://`.
- [ ] **Step 2: Verify code style**
  - Run `docker compose exec app composer cs-check`. Expected: no errors.
- [ ] **Step 3: Write the README "Running with Docker" section**:
  - Prerequisites: Docker only.
  - First run: `cp .env.example .env`, edit the salt and passwords, `docker compose up -d --build`, `docker compose exec app composer install`, `docker compose exec app bin/cake migrations migrate`.
  - URLs: app http://localhost:8765, phpMyAdmin http://localhost:8080, DB client `localhost:3307`.
  - The everyday command table, copied from the spec's "Developer workflow" table, plus a phpMyAdmin row.
  - A note that `composer install` may ask "Set Folder Permissions?" and to answer Y.
  - A note that a rebuild is only needed after changing `docker/php/*`.
  - A warning that `docker compose down -v` deletes the database.
  - Keep the skeleton's Layout section and drop the `create-project` instructions.
- [ ] **Step 4: Verify the README by following it** from a clean state
  - Run `docker compose down -v` and `rm -rf vendor`, then run the README's first-run commands exactly as written. Expected: the welcome page at :8765 shows the DB connected and phpMyAdmin at :8080 loads.
- [ ] **Step 5: Commit**
  ```bash
  git add README.md
  git commit -m "docs: add Docker development workflow to README"
  ```
