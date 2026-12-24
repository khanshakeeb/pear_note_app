# REST API for pear_note_app

Date: 2026-12-24
Status: Implemented. There is no login yet, see "Not done yet".

## Intent

Give the notes app a JSON REST API. This file records the URLs, the response
format and the rules behind them, so viewers and their AI coding agents can
reproduce or extend it.

## Endpoints

The API has five resources: `users`, `notebooks`, `notes`, `tags` and `files`.
Each one has the same URLs, for example for notes:

| Request | Action | Success code |
|---|---|---|
| `GET /api/notes?page=1` | `index` | 200 |
| `GET /api/notes/1` | `view` | 200 |
| `POST /api/notes` | `add` | 201 |
| `PUT` or `PATCH /api/notes/1` | `edit` | 200 |
| `DELETE /api/notes/1` | `delete` | 200 |

`GET /health` is outside `/api`. It returns 200 if the database answers and 503
if it doesn't.

## Responses

- **One record:** `{"note": {...}}`
- **A list:** `{"notes": [...], "pagination": {"page": 1, "pages": 3, "total": 60}}`
- **Deleted:** `{"message": "The note has been deleted."}`
- **Invalid data (422):** `{"errors": {"title": {"_required": "This field is required"}}}`
- **Other errors:** `{"message": "...", "url": "...", "code": 404}`. Broken JSON
  gives 400 and a missing record gives 404. In debug mode, `file` and `line` are
  added.

## Rules for API controllers in this project

1. **Extend `ApiController`,** not `AppController`. It makes every response JSON,
   so no templates are needed.
2. **Send data with `$this->respond($data, $status)`.**
3. **Add the route** with `$builder->resources('Name')` in the `/api` scope of
   `config/routes.php`. There are no catch-all routes, so a controller without a
   route can't be reached.
4. **Require foreign keys on create.** Bake doesn't do this. Add
   `->requirePresence('user_id', 'create')` in the table class. Without it, a
   missing `user_id` gives a 500 database error instead of a 422.
5. **Test every action** in `tests/TestCase/Controller/`.

## How it was made

1. Bake the controllers:

   ```bash
   bin/cake bake controller Users
   bin/cake bake controller Notebooks
   bin/cake bake controller Notes
   bin/cake bake controller Tags
   bin/cake bake controller Files
   ```

2. Rewrite them by hand to return JSON. Bake's controllers render HTML pages and
   redirect after saving. Baking them again would overwrite this work.
3. In `src/Application.php`, skip the CSRF check for `/api/`. It protects HTML
   forms, and API clients don't send a CSRF token.
4. In `src/Controller/ErrorController.php`, return errors under `/api/` as JSON.

## Try it

```bash
curl http://localhost:8765/api/notes/1

curl -X POST http://localhost:8765/api/tags \
  -H 'Content-Type: application/json' \
  -d '{"user_id":1,"name":"php"}'
```

## Not done yet

Don't put the API online before these are fixed:

- **No login.** Anyone who can reach the API can read, change and delete
  everything. If login uses cookies, `/api` needs CSRF protection again.
- **Passwords are saved as plain text** by `POST /api/users`. The `User` entity
  has to hash them.
- **`reset_password` is in the responses.** Add it to `$_hidden` in the `User`
  entity.
- **Owners aren't checked.** Clients choose the `user_id`, and a note can go in
  another user's notebook.
- **No file uploads.** `/api/files` only saves the details of a file, not the
  file itself.
