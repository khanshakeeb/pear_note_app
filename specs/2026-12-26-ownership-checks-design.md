# Ownership checks for pear_note_app

Date: 2026-12-26
Status: Implemented.

## Intent

Login (`specs/2026-12-25-jwt-authentication-design.md`) answers "who are you?".
This answers "what are you allowed to touch?": your own data and nothing else.

Checking only notes isn't enough. Other endpoints also return notes, and
`PATCH /api/users/2` would let anyone change another user's password and log in
as them. So the rules cover the whole API.

## Rules

1. **The owner comes from the token.** Notes, notebooks, tags and files get the
   `user_id` of the logged-in user. A `user_id` sent by the client is ignored,
   both when creating and when updating.
2. **Lists only show your own records.**
3. **Someone else's record gives a 404,** the same as one that doesn't exist. A 403
   would reveal that it exists.
4. **Records can only be linked to your own records.** A note needs your own notebook
   and tags, and a file needs your own note. Anything else gives a 422.
5. **Clients can't send nested records.** The one exception is choosing a note's
   tags by id: `"tags": {"_ids": [1, 2]}`. Tag a note from the note, not from the tag.
6. **Users can only view, update and delete themselves.** They can only change
   `name`, `email` and `password`.
7. **`GET /api/users` and `POST /api/users` are gone.** The first showed everyone's
   email, and `POST /api/signup` replaces the second.

## How it works

- `OwnerBehavior` adds the `ownedBy` finder: "where `user_id` is me".
- `ApiController::userId()` returns the id of the logged-in user.
- `$_accessible` in the entities lists what clients may set. `user_id` isn't in it.
- `buildRules()` in the table classes checks the links between records.

## Approaches

- **Our own `ownedBy` finder (chosen).** Little code, no new package, and easy to
  explain. Every new controller has to remember to use it.
- **CakePHP's Authorization plugin.** The official way, with a policy class for each
  model. Better for roles and sharing, but too much for "is it mine?".

## Not included

- Admin users and sharing notes with other people.
