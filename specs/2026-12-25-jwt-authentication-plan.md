# JWT Authentication Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Users can sign up and log in to the REST API, and every other `/api` request needs a valid JWT.

**Architecture:** CakePHP's Authentication plugin runs as middleware and picks one check per request: email and password for login, the token for everything else. `ApiController` loads the plugin's component, which turns requests without a user into a 401. A new `AuthController` holds `signup` and `login`.

**Tech Stack:** CakePHP 5.3, `cakephp/authentication` ^4.0, `firebase/php-jwt` ^7.0, PHPUnit.

**Spec:** `specs/2026-12-25-jwt-authentication-design.md`

## Global Constraints

- Run PHP and Composer in Docker: `docker compose exec -u www-data app ...`. Below, `APP` stands for that prefix.
- PHP 8.2. Start new PHP files with `declare(strict_types=1);`. Code must pass `APP composer cs-check`.
- Keep code short and commented in plain language. Viewers follow along.
- Header: `Authorization: Bearer <token>`. Algorithm: `HS256`. Key: `Security::getSalt()`. Lifetime: 3600 seconds. Claims: `sub`, `iat`, `exp`.
- Login failure is always 401 `{"message": "Invalid email or password."}`.
- No migrations: `users` already has every column we need.
- One commit per task, so each can be shown on screen as one diff.

## Review Focus

1. **Logging in while sending another user's token:** the email and password must win (Task 3, `testLoginIgnoresToken`).
2. **Login with a missing or non-text password:** 401, not a 500 (Task 3, `testLoginBadInput`).
3. **Logging in twice:** saving `last_login` must not hash the password again and lock the user out (Task 3, `testLoginTwice`).
4. **A token whose user was deleted:** 401, not a 500 (Task 4, `testDeletedUser`).
5. **`SECURITY_SALT` under 32 characters:** login gives a 500. Say so in `.env.example` and the README (Task 5).

## Files

| File | Change |
|---|---|
| `composer.json`, `composer.lock`, `config/plugins.php` | Install and load the plugin |
| `src/Model/Entity/User.php` | Hash passwords, hide `reset_password` |
| `src/Model/Table/UsersTable.php` | `findActive()` |
| `src/Controller/AuthController.php` | New: `signup`, `login` |
| `src/Application.php` | Middleware and `getAuthenticationService()` |
| `src/Controller/ApiController.php` | Require a logged-in user |
| `config/routes.php` | Two routes |
| `tests/ApiAuthTrait.php` | New: test helper that sends JSON and tokens |

---

### Task 1: Install the packages and hash passwords

**Files:**
- Modify: `composer.json`, `composer.lock`, `config/plugins.php`, `src/Model/Entity/User.php`
- Test: `tests/TestCase/Model/Entity/UserTest.php` (new)

**Interfaces:**
- Produces: `User::_setPassword(string $password): string`, which hashes whenever `password` is set.

- [ ] **Step 1: Branch and commit the docs.** Start Docker Desktop first.

  ```bash
  git switch -c feature/jwt-auth
  git add AGENTS.md specs/
  git commit -m "docs: add JWT authentication spec and plan"
  docker compose up -d
  APP composer test   # expected: all tests pass before we change anything
  ```

- [ ] **Step 2: Install and load the plugin**

  ```bash
  APP composer require "cakephp/authentication:^4.0" "firebase/php-jwt:^7.0"
  APP bin/cake plugin load Authentication
  ```

  Expected: `config/plugins.php` now lists `Authentication`, with no `onlyDebug` or `onlyCli`.

- [ ] **Step 3: Write the failing tests** in `UserTest`

  ```php
  public function testPasswordIsHashed(): void
  {
      $user = new User(['password' => 'secret123']);
      $this->assertNotSame('secret123', $user->password);
      $this->assertTrue(password_verify('secret123', $user->password));
  }

  public function testSecretsAreHidden(): void
  {
      $user = new User(['name' => 'Alice', 'password' => 'secret123', 'reset_password' => 'abc']);
      $this->assertSame(['name' => 'Alice'], $user->toArray());
  }
  ```

- [ ] **Step 4: Run** `APP vendor/bin/phpunit tests/TestCase/Model/Entity/UserTest.php`. Expected: both FAIL.
- [ ] **Step 5: Edit the `User` entity.** Add `protected function _setPassword(string $password): string`, using the plugin's `Authentication\PasswordHasher\DefaultPasswordHasher`. Add `'reset_password'` to `$_hidden`.
- [ ] **Step 6: Run** `APP composer check`. Expected: PASS.
- [ ] **Step 7: Commit:** `feat: install authentication plugin and hash passwords`

### Task 2: Signup

**Files:**
- Create: `src/Controller/AuthController.php`, `tests/ApiAuthTrait.php`
- Modify: `config/routes.php`
- Test: `tests/TestCase/Controller/AuthControllerTest.php` (new)

**Interfaces:**
- Consumes: password hashing from Task 1.
- Produces: `AuthController extends ApiController` with `signup(): void`.
- Produces: `App\Test\ApiAuthTrait` with these two methods. CakePHP clears the headers after each request, so call `sendJson()` before every request.
  - `sendJson(?string $token = null): void` calls `configRequest()` with the JSON `Content-Type` and `Accept` headers, plus `Authorization: Bearer $token` if a token is given.
  - `tokenFor(int $userId = 1, int $lifetime = 3600): string` returns `JWT::encode()` of `sub` (as a string), `iat` and `exp`, signed as in Global Constraints. A negative lifetime makes an expired token.

- [ ] **Step 1: Write `ApiAuthTrait`** as described above.
- [ ] **Step 2: Write the failing tests** in `AuthControllerTest`. Use the `app.Users` fixture and call `sendJson()` in `setUp()`.

  | Test | Request to `/api/signup` | Assert |
  |---|---|---|
  | `testSignup` | name `Alice`, email `alice@example.com`, password `secret123` | 201; `user.email` matches; no `password` key in `user`; the saved hash passes `password_verify` |
  | `testSignupIgnoresOtherFields` | the same, plus `"active": false` and `"reset_password": "x"` | 201; the saved user has `active === true` and `reset_password === null` |
  | `testSignupInvalid` | `{}` | 422; `errors` has `name`, `email` and `password` |
  | `testSignupDuplicateEmail` | sign up twice with the same email | second is 422; `errors` has `email` |

- [ ] **Step 3: Run** `APP vendor/bin/phpunit tests/TestCase/Controller/AuthControllerTest.php`. Expected: FAIL with 404s.
- [ ] **Step 4: Add the route** in the `/api` scope: `$builder->post('/signup', ['controller' => 'Auth', 'action' => 'signup']);`
- [ ] **Step 5: Write `signup()`** like `UsersController::add()`, but pass `['fields' => ['name', 'email', 'password']]` to `newEntity()`. Get the table with `$this->fetchTable('Users')`.
- [ ] **Step 6: Run** `APP composer check`. Expected: PASS.
- [ ] **Step 7: Commit:** `feat: add signup endpoint`

### Task 3: Login

**Files:**
- Modify: `src/Application.php`, `src/Controller/AuthController.php`, `src/Model/Table/UsersTable.php`, `config/routes.php`, `tests/Fixture/UsersFixture.php`
- Test: `tests/TestCase/Controller/AuthControllerTest.php`

**Interfaces:**
- Consumes: `sendJson()` and `tokenFor()` from Task 2.
- Produces: `UsersTable::findActive(SelectQuery $query): SelectQuery`, which keeps users with `active` = true.
- Produces: `Application implements AuthenticationServiceProviderInterface`, with `getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface`.
- Produces: `AuthController::login(): void` and `private function createToken(User $user): string`.

- [ ] **Step 1: Make the fixture user able to log in.** In `UsersFixture`, set `email` to `user@example.com` and `password` to `password_hash('secret123', PASSWORD_DEFAULT)`. Keep it at one user, because other tests count them.
- [ ] **Step 2: Write the failing tests.** "Correct login" means `user@example.com` / `secret123`.

  | Test | Request to `/api/login` | Assert |
  |---|---|---|
  | `testLogin` | correct login | 200; `user.id` is 1; the decoded token has `sub` `'1'` and `exp - iat` of 3600; `last_login` differs from the fixture's value |
  | `testLoginWrongPassword` | password `wrong` | 401; body is exactly `{"message": "Invalid email or password."}` |
  | `testLoginUnknownEmail` | email `nobody@example.com` | the same 401 body |
  | `testLoginInactive` | set user 1's `active` to false, then correct login | the same 401 body |
  | `testLoginBadInput` | `{}`, then `{"email": "user@example.com", "password": ["x"]}` | the same 401 body both times |
  | `testLoginTwice` | correct login, two times | 200 both times |
  | `testLoginIgnoresToken` | sign up Alice, then log in as Alice with `sendJson($this->tokenFor(1))` | 200; `user.email` is `alice@example.com` |

- [ ] **Step 3: Run** the `AuthControllerTest` file. Expected: the new tests FAIL with 404s.
- [ ] **Step 4: Add `findActive()` and the route** `$builder->post('/login', ['controller' => 'Auth', 'action' => 'login']);`
- [ ] **Step 5: Set up authentication in `Application`.** Add `new AuthenticationMiddleware($this)` after the CSRF middleware. This is the part to explain on screen, so use this code:

  ```php
  public function getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface
  {
      $service = new AuthenticationService();
      // Only find users with active = true
      $resolver = ['className' => 'Authentication.Orm', 'finder' => 'active'];
      $params = (array)$request->getAttribute('params');

      // Login: check the email and password
      if (($params['controller'] ?? null) === 'Auth' && ($params['action'] ?? null) === 'login') {
          $fields = ['username' => 'email', 'password' => 'password'];
          $service->loadAuthenticator('Authentication.Form', [
              'fields' => $fields,
              'identifier' => [
                  'className' => 'Authentication.Password',
                  'fields' => $fields,
                  'resolver' => $resolver,
              ],
          ]);

          return $service;
      }

      // Everything else: check the token
      $service->loadAuthenticator('Authentication.Jwt', [
          'identifier' => ['className' => 'Authentication.JwtSubject', 'resolver' => $resolver],
          'secretKey' => Security::getSalt(),
          'algorithm' => 'HS256',
          'returnPayload' => false, // load the user from the database
          'queryParam' => null, // no ?token= in URLs, they end up in logs
      ]);

      return $service;
  }
  ```

- [ ] **Step 6: Write `login()` and `createToken()`.** Read the result from `$this->request->getAttribute('authenticationResult')`. If it isn't valid, respond with the 401. Otherwise `getData()` is the `User`: set `last_login` to now, save, and respond with `token` and `user`. `createToken()` uses `JWT::encode()` with the values in Global Constraints and `time()`.
- [ ] **Step 7: Run** `APP composer check`. Expected: PASS.
- [ ] **Step 8: Commit:** `feat: add login endpoint that returns a JWT`

### Task 4: Require a token everywhere else

**Files:**
- Modify: `src/Controller/ApiController.php`, `src/Controller/AuthController.php`
- Modify: `tests/TestCase/Controller/{Users,Notebooks,Notes,Tags,Files}ControllerTest.php`
- Test: `tests/TestCase/Controller/ApiAuthenticationTest.php` (new)

**Interfaces:**
- Consumes: `sendJson()`, `tokenFor()` and the authentication service from Task 3.
- Produces: every controller that extends `ApiController` needs a token, unless it calls `$this->Authentication->allowUnauthenticated([...])`.

- [ ] **Step 1: Write the failing tests** in `ApiAuthenticationTest`, using the `app.Users` and `app.Tags` fixtures. Each one requests `GET /api/tags`.

  | Test | Token | Assert |
  |---|---|---|
  | `testNoToken` | none | 401, JSON, `message` is `Please log in and send a valid token.` |
  | `testValidToken` | `tokenFor(1)` | 200 |
  | `testExpiredToken` | `tokenFor(1, -10)` | 401 |
  | `testChangedToken` | `tokenFor(1)` with its payload part replaced by the one from `tokenFor(2)` | 401 |
  | `testNonsenseToken` | `abc` | 401 |
  | `testTokenInUrl` | none, but `GET /api/tags?token=` + `tokenFor(1)` | 401 |
  | `testInactiveUser` | `tokenFor(1)` after setting `active` to false | 401 |
  | `testDeletedUser` | `tokenFor(999)` | 401 |

- [ ] **Step 2: Run** that file. Expected: every test except `testValidToken` FAILS with a 200.
- [ ] **Step 3: Require a user in `ApiController::initialize()`.** Load `Authentication.Authentication` with `unauthenticatedMessage` set to `Please log in and send a valid token.`
- [ ] **Step 4: Open signup and login.** In `AuthController::initialize()`, call the parent, then `allowUnauthenticated(['signup', 'login'])`.
- [ ] **Step 5: Run** `APP composer test`. Expected: the new tests PASS, and the five older API test files FAIL with 401s. That proves the API is locked.
- [ ] **Step 6: Give the older tests a token.** In those five files, add `use ApiAuthTrait;`, make sure `app.Users` is in `$fixtures`, and replace the `configRequest(...)` call in `setUp()` with `$this->sendJson($this->tokenFor());`.
- [ ] **Step 7: Run** `APP composer check`. Expected: PASS.
- [ ] **Step 8: Commit:** `feat: require a JWT for the API`

### Task 5: Update the docs and try it for real

**Files:**
- Modify: `specs/2026-12-24-rest-api-design.md`, `specs/2026-12-25-jwt-authentication-design.md`, `README.md`, `.env.example`

- [ ] **Step 1: Try it through Apache.** Tests skip Apache, so check the real server too.

  ```bash
  curl -i -X POST http://localhost:8765/api/signup -H 'Content-Type: application/json' \
    -d '{"name":"Alice","email":"alice@example.com","password":"secret123"}'   # 201
  curl -i -X POST http://localhost:8765/api/login -H 'Content-Type: application/json' \
    -d '{"email":"alice@example.com","password":"secret123"}'                  # 200 and a token
  curl -i http://localhost:8765/api/notes                                      # 401
  curl -i http://localhost:8765/api/notes -H 'Authorization: Bearer <token>'   # 200
  curl -i http://localhost:8765/health                                         # 200
  ```

  Afterwards, delete the Alice user this created.

- [ ] **Step 2: Update the REST API spec.** Change its status line, add the two endpoints, and add the token to the "Try it" commands. Add the rule "controllers need a token unless they call `allowUnauthenticated()`". Remove the fixed items from "Not done yet" (no login, plain text passwords, `reset_password`). Keep the ownership and file upload items.
- [ ] **Step 3: Update the JWT spec's status** to `Implemented.`
- [ ] **Step 4: Update the README and `.env.example`.** Add a short "Log in to the API" section with the signup, login and notes commands. Add a troubleshooting row: login gives a 500 with "Provided key is too short" → use a `SECURITY_SALT` of at least 32 characters, then run `docker compose up -d`. Put the 32-character minimum in the `.env.example` comment too.
- [ ] **Step 5: Run** `APP composer check` one last time. Expected: PASS.
- [ ] **Step 6: Commit:** `docs: document JWT authentication`
