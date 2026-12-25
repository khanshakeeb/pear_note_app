# JWT authentication for pear_note_app

Date: 2026-12-25
Status: Approved, not implemented yet.
Plan: `specs/2026-12-25-jwt-authentication-plan.md`

## Intent

Let people sign up and log in to the REST API. Login returns a JWT (a signed
token), and every other API request must send it. This episode answers "who are
you?". The next one answers "what are you allowed to touch?".

## Endpoints

| Request | Token needed? | Success | Failure |
|---|---|---|---|
| `POST /api/signup` | No | 201 `{"user": {...}}` | 422 `{"errors": {...}}` |
| `POST /api/login` | No | 200 `{"token": "...", "user": {...}}` | 401 `{"message": "Invalid email or password."}` |
| Every other `/api/...` URL | Yes | As before | 401 `{"message": "...", "url": "...", "code": 401}` |

`/health` and the HTML pages stay public.

## Rules

1. **Signup accepts only `name`, `email` and `password`.** Other fields, such as
   `active`, are ignored.
2. **Passwords are always hashed.** The `User` entity does it, so it works for
   signup, `POST /api/users` and `PATCH /api/users/1`.
3. **`password` and `reset_password` are never in a response.**
4. **Clients send the token in a header:** `Authorization: Bearer <token>`. A token
   in the URL (`?token=`) is not accepted, because URLs end up in logs.
5. **A token lasts 1 hour.** It holds `sub` (the user's id), `iat` (when it was
   made) and `exp` (when it expires). Anyone can read a JWT, so never put secrets
   in it.
6. **Tokens are signed with HS256, using `SECURITY_SALT`.** It must be at least 32
   characters, or `firebase/php-jwt` refuses to use it.
7. **Inactive users are locked out.** If `active` is `false`, login fails and
   tokens they already have stop working.
8. **Login gives the same error every time,** so it doesn't reveal which emails
   have an account.
9. **Login only looks at the email and password.** It ignores any token sent with
   the request.
10. **Login updates `last_login`.**

## Approaches

- **CakePHP's Authentication plugin with `firebase/php-jwt` (chosen).** It's the
  official plugin and does the security-sensitive checks for us.
- **Our own JWT middleware.** One less package, but more security code to write
  and explain.
- **Sessions and cookies.** Simple for a website, but awkward for API clients,
  and `/api` would need CSRF protection again.

## Not in this episode

- **Ownership.** Any logged-in user can still read and change everyone's data,
  including other users' passwords. **Don't put the API online before this is
  fixed.**
- Refresh tokens and logout. Until a token expires, only deactivating or deleting
  the user stops it.
- Password reset, email confirmation, password strength rules and a limit on
  login attempts.
