# REST API for pear_note_app

Date: 2026-12-24
Status: Implemented. Login was added on 2026-12-25, see
`specs/2026-12-25-jwt-authentication-design.md`.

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

Two more endpoints let people in. They are the only ones that work without a
token:

| Request | Success code | Response |
|---|---|---|
| `POST /api/signup` | 201 | `{"user": {...}}` |
| `POST /api/login` | 200 | `{"token": "...", "user": {...}}` |

`GET /health` is outside `/api`. It returns 200 if the database answers and 503
if it doesn't.

## Responses

- **One record:** `{"note": {...}}`
- **A list:** `{"notes": [...], "pagination": {"page": 1, "pages": 3, "total": 60}}`
- **Deleted:** `{"message": "The note has been deleted."}`
- **Invalid data (422):** `{"errors": {"title": {"_required": "This field is required"}}}`
- **Not logged in (401):** the same format as other errors. A failed login only has
  a `message`.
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
5. **Every action needs a token.** `ApiController` takes care of it. To open an
   action to everyone, call `$this->Authentication->allowUnauthenticated(['name'])`
   in the controller's `initialize()`, like `AuthController` does.
6. **Test every action** in `tests/TestCase/Controller/`. Use `ApiAuthTrait` to send
   a token.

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
# Log in first (use an email from your users table) and copy the token
curl -X POST http://localhost:8765/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"you@example.com","password":"secret123"}'

curl http://localhost:8765/api/notes/1 -H 'Authorization: Bearer <token>'

curl -X POST http://localhost:8765/api/tags \
  -H 'Authorization: Bearer <token>' \
  -H 'Content-Type: application/json' \
  -d '{"user_id":1,"name":"php"}'
```

### With Postman

Import `postman/pear_note_app.postman_collection.json`. It has every endpoint.

- **Log in** saves the token, and the collection sends it with every request except
  signup, login and the health check.
- **Create** requests save the new id for the view, update and delete requests.
- **The Users folder works on a second user,** so you don't delete your own account
  by accident.
- **When you add or change an endpoint, update the collection too.** If you export
  it from Postman, clear the `token` variable before you commit it.

## Not done yet

Don't put the API online before these are fixed:

- **Owners aren't checked.** Any logged-in user can read, change and delete
  everyone's data, even other users' passwords. Clients choose the `user_id`, and
  a note can go in another user's notebook.
- **No file uploads.** `/api/files` only saves the details of a file, not the
  file itself.
