<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\TagsController Test Case
 *
 * @link \App\Controller\TagsController
 */
class TagsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Tags',
        'app.Users',
        'app.Notes',
        'app.NotesTags',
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
     * @link \App\Controller\TagsController::index()
     */
    public function testIndex(): void
    {
        $this->get('/api/tags');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertCount(1, $body['tags']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'total' => 1], $body['pagination']);
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\TagsController::view()
     */
    public function testView(): void
    {
        $this->get('/api/tags/1');

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['tag']['id']);
    }

    /**
     * A missing record gives a 404 as JSON.
     *
     * @return void
     * @link \App\Controller\TagsController::view()
     */
    public function testViewNotFound(): void
    {
        $this->get('/api/tags/999');

        $this->assertResponseCode(404);
        $this->assertContentType('application/json');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\TagsController::add()
     */
    public function testAdd(): void
    {
        $this->post('/api/tags', (string)json_encode([
            'user_id' => 1,
            'name' => 'php',
        ]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->getTableLocator()->get('Tags')->find()->count());
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\TagsController::add()
     */
    public function testAddInvalid(): void
    {
        $this->post('/api/tags', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('name', $body['errors']);
        $this->assertArrayHasKey('user_id', $body['errors']);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\TagsController::edit()
     */
    public function testEdit(): void
    {
        $this->patch('/api/tags/1', (string)json_encode(['name' => 'Changed']));

        $this->assertResponseCode(200);
        $this->assertSame('Changed', $this->getTableLocator()->get('Tags')->get(1)->get('name'));
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\TagsController::delete()
     */
    public function testDelete(): void
    {
        $this->delete('/api/tags/1');

        $this->assertResponseCode(200);
        $this->assertSame(0, $this->getTableLocator()->get('Tags')->find()->count());
    }
}
