# Database schema and migrations for pear_note_app

Date: 2026-12-22
Status: Implemented. All six migrations run cleanly on MariaDB 11.4.

## Intent

Create the tables for the notes app with CakePHP migrations. This file records
the schema, the rules behind it, and where the files differ from plain
`bake` output, so viewers and their AI coding agents can reproduce or extend it.

## Schema

Every table has an auto-increment integer `id`. Columns are `NOT NULL` unless
marked nullable.

| Table | Columns | Foreign keys |
|---|---|---|
| `users` | `name`, `email` (unique), `password`, `active` (default `true`), `reset_password` (nullable), `last_login` (timestamp, nullable), `created`, `modified` | none |
| `notebooks` | `user_id`, `title`, `created`, `modified` | `user_id` → `users` |
| `notes` | `user_id`, `notebook_id`, `title`, `content` (text), `created`, `modified` | `user_id` → `users`, `notebook_id` → `notebooks` |
| `tags` | `user_id`, `name`, `created` | `user_id` → `users` |
| `notes_tags` | `note_id`, `tag_id` | `note_id` → `notes`, `tag_id` → `tags` |
| `files` | `original_name`, `stored_name`, `extension`, `path` (text), `mime_type`, `size` (biginteger), `created` (timestamp), `modified` (timestamp), `note_id`, `user_id` | `note_id` → `notes`, `user_id` → `users` |

`created` and `modified` are `datetime`, except in `files`, where they are
`timestamp`.

Relationships:

- A user has many notebooks, notes, tags and files.
- A notebook has many notes.
- A note has many files.
- Notes and tags are many-to-many, through `notes_tags`.

## Rules for migrations in this project

1. **Use `created` and `modified`,** not `created_at` and `updated_at`.
   CakePHP's Timestamp behavior fills these names in without extra
   configuration.
2. **Use `references` for foreign keys,** not `integer`. `user_id:references`
   creates the column and the constraint.
3. **Give every foreign key a unique name:** `fk_<table>_<column>`, for example
   `fk_notes_user_id`. Bake names it `fk_user_id` in every table, but MariaDB
   11.4 needs constraint names to be unique across the whole database.
4. **Name join tables in the plural, in alphabetical order:** `notes_tags`, not
   `note_tags`. CakePHP finds the table by this name.
5. **Make a column nullable if a new row won't have a value yet.** Add `?` to the
   type and quote it, because zsh treats `?` as a wildcard:
   `"last_login:timestamp?"`.
6. **Create parent tables first.** Migrations run in timestamp order, and a
   foreign key can only point at a table that exists.

The migration files keep the `change()` method that Bake generates. CakePHP can
reverse it automatically on rollback.

## How the migrations were made

If you cloned the repo, the files are already in `config/Migrations/`. Don't bake
them again. Just run `migrations migrate` (step 3).

### 1. Bake

Open a shell in the container with
`docker compose exec -u www-data app bash`, then run:

```bash
bin/cake bake migration CreateUsers name:string email:string:unique \
  password:string active:boolean "reset_password:string?" \
  "last_login:timestamp?" created:datetime modified:datetime

bin/cake bake migration CreateNotebooks user_id:references title:string \
  created:datetime modified:datetime

bin/cake bake migration CreateNotes user_id:references notebook_id:references \
  title:string content:text created:datetime modified:datetime

bin/cake bake migration CreateTags user_id:references name:string \
  created:datetime

bin/cake bake migration CreateNotesTags note_id:references tag_id:references

bin/cake bake migration CreateFiles original_name:string stored_name:string \
  extension:string path:text mime_type:string size:biginteger \
  created:timestamp modified:timestamp note_id:references user_id:references
```

### 2. Edit by hand

Make these edits before migrating. Bake doesn't do them for you.

- **`CreateUsers`:** in the `active` column, change `'default' => null` to
  `'default' => true`.
- **Every file with a foreign key:** change the name in `setName()`:

| File | Bake's name | Change to |
|---|---|---|
| `CreateNotebooks` | `fk_user_id` | `fk_notebooks_user_id` |
| `CreateNotes` | `fk_user_id` | `fk_notes_user_id` |
| `CreateNotes` | `fk_notebook_id` | `fk_notes_notebook_id` |
| `CreateTags` | `fk_user_id` | `fk_tags_user_id` |
| `CreateNotesTags` | `fk_note_id` | `fk_notes_tags_note_id` |
| `CreateNotesTags` | `fk_tag_id` | `fk_notes_tags_tag_id` |
| `CreateFiles` | `fk_note_id` | `fk_files_note_id` |
| `CreateFiles` | `fk_user_id` | `fk_files_user_id` |

### 3. Migrate and check

```bash
bin/cake migrations migrate
bin/cake migrations status    # all six should say "up"
```

## Demo data

The seeds in `config/Seeds/` fill every table except `files` with random data
from Faker. Every demo user has the password `secret123`.

```bash
bin/cake migrations seed
```

- **Seeds run alphabetically by default.** `getDependencies()` in each seed makes
  parent tables run first.
- **Run them on empty tables.** Running them twice adds more rows, and some notes
  can get the same tag twice.
- **To start again, reset the database.** This deletes all data:

  ```bash
  bin/cake migrations rollback -t 0 && bin/cake migrations migrate && bin/cake migrations seed
  ```

## Things to know

- **Deletes cascade.** Deleting a user deletes their notebooks, notes, tags and
  files rows. Deleting a notebook deletes its notes. Deleting a note deletes its
  files rows and tag links. This is Bake's default.
- **Uploaded files stay on disk.** The cascade only removes the `files` rows, so
  app code has to delete the real files.
- **The database doesn't check that owners match.** For example, it would accept
  a note in another user's notebook. App code has to check this.

## Open question

Duplicates are currently allowed: a note can have the same tag twice, and a user
can have two tags with the same name. Unique indexes on
`notes_tags (note_id, tag_id)` and `tags (user_id, name)` would prevent this.
They were suggested but haven't been decided on or added.
