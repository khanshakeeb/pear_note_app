<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\UsersController Test Case
 *
 * @link \App\Controller\UsersController
 */
class UsersControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.Files',
        'app.Notebooks',
        'app.Notes',
        'app.Tags',
    ];

    /**
     * Send and receive JSON in every test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->configRequest([
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
        ]);
    }

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\UsersController::index()
     */
    public function testIndex(): void
    {
        $this->get('/api/users');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertCount(1, $body['users']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'total' => 1], $body['pagination']);
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\UsersController::view()
     */
    public function testView(): void
    {
        $this->get('/api/users/1');

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['user']['id']);
    }

    /**
     * A missing record gives a 404 as JSON.
     *
     * @return void
     * @link \App\Controller\UsersController::view()
     */
    public function testViewNotFound(): void
    {
        $this->get('/api/users/999');

        $this->assertResponseCode(404);
        $this->assertContentType('application/json');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\UsersController::add()
     */
    public function testAdd(): void
    {
        $this->post('/api/users', (string)json_encode([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret123',
        ]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->getTableLocator()->get('Users')->find()->count());
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\UsersController::add()
     */
    public function testAddInvalid(): void
    {
        $this->post('/api/users', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('name', $body['errors']);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\UsersController::edit()
     */
    public function testEdit(): void
    {
        $this->patch('/api/users/1', (string)json_encode(['name' => 'Changed']));

        $this->assertResponseCode(200);
        $this->assertSame('Changed', $this->getTableLocator()->get('Users')->get(1)->get('name'));
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\UsersController::delete()
     */
    public function testDelete(): void
    {
        $this->delete('/api/users/1');

        $this->assertResponseCode(200);
        $this->assertSame(0, $this->getTableLocator()->get('Users')->find()->count());
    }
}
