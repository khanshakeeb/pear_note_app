# Instructions for AI coding agents

pear_note_app is a CakePHP 5 notes app built in a YouTube tutorial series.
Viewers follow along, so keep code simple and easy to explain.

## Read the specs first

Design decisions live in `specs/`. Read the one that fits your task:

- `specs/2026-12-21-docker-dev-environment-design.md`: Docker setup
- `specs/2026-12-22-database-schema-design.md`: tables, relationships and
  migration rules
- `specs/2026-12-24-rest-api-design.md`: REST API endpoints, response format and
  controller rules
- `specs/2026-12-25-jwt-authentication-design.md`: signup, login and API tokens
- `specs/2026-12-26-ownership-checks-design.md`: users can only reach their own data

Put new specs in `specs/` too, and add them to this list.

## Running commands

PHP and Composer run inside Docker, not on the host:

```bash
docker compose exec -u www-data app bin/cake ...
docker compose exec -u www-data app composer ...
```

## Migrations

- Keep the `change()` method that Bake generates. This overrides the CakePHP
  skill in `.claude/skills/cakephp`, which asks for `up()` and `down()`.
- Before adding a table, read "Rules for migrations in this project" in the
  database schema spec.
