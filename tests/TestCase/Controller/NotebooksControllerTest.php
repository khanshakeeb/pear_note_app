<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\NotebooksController Test Case
 *
 * @link \App\Controller\NotebooksController
 */
class NotebooksControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Notebooks',
        'app.Users',
        'app.Notes',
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
     * @link \App\Controller\NotebooksController::index()
     */
    public function testIndex(): void
    {
        $this->get('/api/notebooks');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertCount(1, $body['notebooks']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'total' => 1], $body['pagination']);
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\NotebooksController::view()
     */
    public function testView(): void
    {
        $this->get('/api/notebooks/1');

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['notebook']['id']);
    }

    /**
     * A missing record gives a 404 as JSON.
     *
     * @return void
     * @link \App\Controller\NotebooksController::view()
     */
    public function testViewNotFound(): void
    {
        $this->get('/api/notebooks/999');

        $this->assertResponseCode(404);
        $this->assertContentType('application/json');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\NotebooksController::add()
     */
    public function testAdd(): void
    {
        $this->post('/api/notebooks', (string)json_encode([
            'user_id' => 1,
            'title' => 'Work',
        ]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->getTableLocator()->get('Notebooks')->find()->count());
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\NotebooksController::add()
     */
    public function testAddInvalid(): void
    {
        $this->post('/api/notebooks', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('title', $body['errors']);
        $this->assertArrayHasKey('user_id', $body['errors']);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\NotebooksController::edit()
     */
    public function testEdit(): void
    {
        $this->patch('/api/notebooks/1', (string)json_encode(['title' => 'Changed']));

        $this->assertResponseCode(200);
        $this->assertSame('Changed', $this->getTableLocator()->get('Notebooks')->get(1)->get('title'));
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\NotebooksController::delete()
     */
    public function testDelete(): void
    {
        $this->delete('/api/notebooks/1');

        $this->assertResponseCode(200);
        $this->assertSame(0, $this->getTableLocator()->get('Notebooks')->find()->count());
    }
}
