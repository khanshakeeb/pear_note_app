<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\NotesController Test Case
 *
 * @link \App\Controller\NotesController
 */
class NotesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Notes',
        'app.Users',
        'app.Notebooks',
        'app.Files',
        'app.Tags',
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
     * @link \App\Controller\NotesController::index()
     */
    public function testIndex(): void
    {
        $this->get('/api/notes');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertCount(1, $body['notes']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'total' => 1], $body['pagination']);
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\NotesController::view()
     */
    public function testView(): void
    {
        $this->get('/api/notes/1');

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['note']['id']);
    }

    /**
     * A missing record gives a 404 as JSON.
     *
     * @return void
     * @link \App\Controller\NotesController::view()
     */
    public function testViewNotFound(): void
    {
        $this->get('/api/notes/999');

        $this->assertResponseCode(404);
        $this->assertContentType('application/json');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\NotesController::add()
     */
    public function testAdd(): void
    {
        $this->post('/api/notes', (string)json_encode([
            'user_id' => 1,
            'notebook_id' => 1,
            'title' => 'My note',
            'content' => 'Hello',
        ]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->getTableLocator()->get('Notes')->find()->count());
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\NotesController::add()
     */
    public function testAddInvalid(): void
    {
        $this->post('/api/notes', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('title', $body['errors']);
        $this->assertArrayHasKey('user_id', $body['errors']);
        $this->assertArrayHasKey('notebook_id', $body['errors']);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\NotesController::edit()
     */
    public function testEdit(): void
    {
        $this->patch('/api/notes/1', (string)json_encode(['title' => 'Changed']));

        $this->assertResponseCode(200);
        $this->assertSame('Changed', $this->getTableLocator()->get('Notes')->get(1)->get('title'));
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\NotesController::delete()
     */
    public function testDelete(): void
    {
        $this->delete('/api/notes/1');

        $this->assertResponseCode(200);
        $this->assertSame(0, $this->getTableLocator()->get('Notes')->find()->count());
    }
}
