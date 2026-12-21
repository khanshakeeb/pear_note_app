# Pear Note App

A notes app built with [CakePHP](https://cakephp.org) 5 for a YouTube tutorial series.

## Running with Docker

You only need [Docker Desktop](https://www.docker.com/products/docker-desktop/)
(or Docker Engine on Linux). PHP, Composer and MariaDB all run in containers.

| Service | What it is | Open it at |
|---|---|---|
| `app` | PHP 8.2 + Apache | http://localhost:8765 |
| `phpmyadmin` | Database admin UI | http://localhost:8080 |
| `db` | MariaDB 11.4 | `localhost:3307` from a DB client (TablePlus, DBeaver) |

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

Log in to phpMyAdmin with `MARIADB_USER` / `MARIADB_PASSWORD` from `.env`,
or as `root` with `MARIADB_ROOT_PASSWORD` to create databases and users.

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
| DB shell | `docker compose exec db mariadb -u pear -p pear_note_app` |
| Reset DB (**deletes all data**) | `docker compose down -v` |

Edit code, save, refresh the browser. No restart needed.
Rebuild (`docker compose up -d --build`) only after changing files in `docker/php/`
or `HOST_UID`/`HOST_GID` in `.env`.

Your database is stored in the `db-data` volume and survives `docker compose down`.
Only `docker compose down -v` deletes it.

## Layout

The app skeleton uses [Milligram](https://milligram.io/) (v1.3) minimalist CSS
framework by default. You can, however, replace it with any other library or
custom styles.
