<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\ApiAuthTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * The API needs a valid token. These tests use /api/tags as an example.
 */
class ApiAuthenticationTest extends TestCase
{
    use ApiAuthTrait;
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.Tags',
    ];

    /**
     * No token gives a 401 as JSON.
     *
     * @return void
     */
    public function testNoToken(): void
    {
        $this->sendJson();
        $this->get('/api/tags');

        $this->assertResponseCode(401);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame('Please log in and send a valid token.', $body['message']);
    }

    /**
     * A valid token opens the API.
     *
     * @return void
     */
    public function testValidToken(): void
    {
        $this->sendJson($this->tokenFor(1));
        $this->get('/api/tags');

        $this->assertResponseCode(200);
    }

    /**
     * Tokens stop working when they expire.
     *
     * @return void
     */
    public function testExpiredToken(): void
    {
        $this->sendJson($this->tokenFor(1, -10));
        $this->get('/api/tags');

        $this->assertResponseCode(401);
    }

    /**
     * Changing what is inside a token breaks its signature.
     *
     * @return void
     */
    public function testChangedToken(): void
    {
        // A token has three parts: header.payload.signature
        [$header, , $signature] = explode('.', $this->tokenFor(2));
        [, $payload] = explode('.', $this->tokenFor(1));

        $this->sendJson("$header.$payload.$signature");
        $this->get('/api/tags');

        $this->assertResponseCode(401);
    }

    /**
     * Something that isn't a token gives a 401, not a server error.
     *
     * @return void
     */
    public function testNonsenseToken(): void
    {
        $this->sendJson('abc');
        $this->get('/api/tags');

        $this->assertResponseCode(401);
    }

    /**
     * Tokens in the URL are not accepted, because URLs end up in logs.
     *
     * @return void
     */
    public function testTokenInUrl(): void
    {
        $this->sendJson();
        $this->get('/api/tags?token=' . $this->tokenFor(1));

        $this->assertResponseCode(401);
    }

    /**
     * Deactivating a user stops the tokens they already have.
     *
     * @return void
     */
    public function testInactiveUser(): void
    {
        $this->getTableLocator()->get('Users')->updateAll(['active' => false], ['id' => 1]);

        $this->sendJson($this->tokenFor(1));
        $this->get('/api/tags');

        $this->assertResponseCode(401);
    }

    /**
     * A token for a user that no longer exists gives a 401.
     *
     * @return void
     */
    public function testDeletedUser(): void
    {
        $this->sendJson($this->tokenFor(999));
        $this->get('/api/tags');

        $this->assertResponseCode(401);
    }
}
