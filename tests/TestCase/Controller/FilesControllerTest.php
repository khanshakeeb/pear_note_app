<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\FilesController Test Case
 *
 * @link \App\Controller\FilesController
 */
class FilesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Files',
        'app.Notes',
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

        $this->configRequest([
            'headers' => ['Content-Type' => 'application/json', 'Accept' => 'application/json'],
        ]);
    }

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\FilesController::index()
     */
    public function testIndex(): void
    {
        $this->get('/api/files');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertCount(1, $body['files']);
        $this->assertSame(['page' => 1, 'pages' => 1, 'total' => 1], $body['pagination']);
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\FilesController::view()
     */
    public function testView(): void
    {
        $this->get('/api/files/1');

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertSame(1, $body['file']['id']);
    }

    /**
     * A missing record gives a 404 as JSON.
     *
     * @return void
     * @link \App\Controller\FilesController::view()
     */
    public function testViewNotFound(): void
    {
        $this->get('/api/files/999');

        $this->assertResponseCode(404);
        $this->assertContentType('application/json');
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\FilesController::add()
     */
    public function testAdd(): void
    {
        $this->post('/api/files', (string)json_encode([
            'user_id' => 1,
            'note_id' => 1,
            'original_name' => 'a.txt',
            'stored_name' => 'b.txt',
            'extension' => 'txt',
            'path' => 'uploads/b.txt',
            'mime_type' => 'text/plain',
            'size' => 10,
        ]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->getTableLocator()->get('Files')->find()->count());
    }

    /**
     * Missing fields give a 422 with the errors.
     *
     * @return void
     * @link \App\Controller\FilesController::add()
     */
    public function testAddInvalid(): void
    {
        $this->post('/api/files', '{}');

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey('original_name', $body['errors']);
        $this->assertArrayHasKey('note_id', $body['errors']);
        $this->assertArrayHasKey('user_id', $body['errors']);
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\FilesController::edit()
     */
    public function testEdit(): void
    {
        $this->patch('/api/files/1', (string)json_encode(['original_name' => 'Changed']));

        $this->assertResponseCode(200);
        $this->assertSame('Changed', $this->getTableLocator()->get('Files')->get(1)->get('original_name'));
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\FilesController::delete()
     */
    public function testDelete(): void
    {
        $this->delete('/api/files/1');

        $this->assertResponseCode(200);
        $this->assertSame(0, $this->getTableLocator()->get('Files')->find()->count());
    }
}
