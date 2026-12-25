<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\ApiAuthTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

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
}
