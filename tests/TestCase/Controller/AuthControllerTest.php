<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\ApiAuthTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Security;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * App\Controller\AuthController Test Case
 *
 * @link \App\Controller\AuthController
 */
class AuthControllerTest extends TestCase
{
    use ApiAuthTrait;
    use IntegrationTestTrait;

    /**
     * A new user to sign up with. The user in the fixture is someone else.
     */
    private const ALICE = ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'secret123'];

    /**
     * The email and password of the user in the fixture.
     */
    private const USER = ['email' => 'user@example.com', 'password' => 'secret123'];

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
    ];

    /**
     * Send and receive JSON in every test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->sendJson();
    }

    /**
     * Signing up saves the user with a hashed password.
     *
     * @return void
     * @link \App\Controller\AuthController::signup()
     */
    public function testSignup(): void
    {
        $this->post('/api/signup', (string)json_encode(self::ALICE));

        $this->assertResponseCode(201);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame('alice@example.com', $body['user']['email']);
        $this->assertArrayNotHasKey('password', $body['user']);

        $user = $this->getTableLocator()->get('Users')->findByEmail('alice@example.com')->firstOrFail();
        $this->assertTrue(password_verify('secret123', $user->password));
    }

    /**
     * New users can't set fields like "active" themselves.
     *
     * @return void
     * @link \App\Controller\AuthController::signup()
     */
    public function testSignupIgnoresOtherFields(): void
    {
        $data = self::ALICE + ['active' => false, 'reset_password' => 'x'];
        $this->post('/api/signup', (string)json_encode($data));

        $this->assertResponseCode(201);
        $user = $this->getTableLocator()->get('Users')->findByEmail('alice@example.com')->firstOrFail();
        $this->assertTrue($user->active);
        $this->assertNull($user->reset_password);
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\AuthController::signup()
     */
    public function testSignupInvalid(): void
    {
        $this->post('/api/signup', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('name', $body['errors']);
        $this->assertArrayHasKey('email', $body['errors']);
        $this->assertArrayHasKey('password', $body['errors']);
    }

    /**
     * An email can only be used once.
     *
     * @return void
     * @link \App\Controller\AuthController::signup()
     */
    public function testSignupDuplicateEmail(): void
    {
        $this->post('/api/signup', (string)json_encode(self::ALICE));
        $this->assertResponseCode(201);

        $this->sendJson();
        $this->post('/api/signup', (string)json_encode(self::ALICE));

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('email', $body['errors']);
    }

    /**
     * Logging in gives a token that is valid for one hour.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLogin(): void
    {
        $users = $this->getTableLocator()->get('Users');
        $lastLogin = $users->get(1)->last_login;

        $this->post('/api/login', (string)json_encode(self::USER));

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['user']['id']);
        $token = JWT::decode($body['token'], new Key(Security::getSalt(), 'HS256'));
        $this->assertSame('1', $token->sub);
        $this->assertSame(3600, $token->exp - $token->iat);
        $this->assertNotEquals($lastLogin, $users->get(1)->last_login);
    }

    /**
     * A wrong password gives a 401.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginWrongPassword(): void
    {
        $this->post('/api/login', (string)json_encode(['password' => 'wrong'] + self::USER));

        $this->assertLoginFailed();
    }

    /**
     * An unknown email gives the same error as a wrong password.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginUnknownEmail(): void
    {
        $this->post('/api/login', (string)json_encode(['email' => 'nobody@example.com'] + self::USER));

        $this->assertLoginFailed();
    }

    /**
     * Inactive users can't log in.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginInactive(): void
    {
        $this->getTableLocator()->get('Users')->updateAll(['active' => false], ['id' => 1]);

        $this->post('/api/login', (string)json_encode(self::USER));

        $this->assertLoginFailed();
    }

    /**
     * Missing or strange input gives a 401, not a server error.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginBadInput(): void
    {
        $this->post('/api/login', '{}');
        $this->assertLoginFailed();

        $this->sendJson();
        $this->post('/api/login', (string)json_encode(['password' => ['x']] + self::USER));
        $this->assertLoginFailed();
    }

    /**
     * Logging in saves the user. That must not change the password.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginTwice(): void
    {
        $this->post('/api/login', (string)json_encode(self::USER));
        $this->assertResponseCode(200);

        $this->sendJson();
        $this->post('/api/login', (string)json_encode(self::USER));
        $this->assertResponseCode(200);
    }

    /**
     * The email and password decide who logs in, not a token from someone else.
     *
     * @return void
     * @link \App\Controller\AuthController::login()
     */
    public function testLoginIgnoresToken(): void
    {
        $this->post('/api/signup', (string)json_encode(self::ALICE));

        $this->sendJson($this->tokenFor(1));
        $this->post('/api/login', (string)json_encode(self::ALICE));

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame('alice@example.com', $body['user']['email']);
    }

    /**
     * Every failed login looks the same.
     *
     * @return void
     */
    private function assertLoginFailed(): void
    {
        $this->assertResponseCode(401);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(['message' => 'Invalid email or password.'], $body);
    }
}
