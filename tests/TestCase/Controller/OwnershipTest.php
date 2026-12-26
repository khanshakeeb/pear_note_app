<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\ApiAuthTrait;
use Cake\Datasource\EntityInterface;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Users can only reach their own data.
 *
 * The fixtures belong to Alice (user 1). In these tests Bob (user 2) is logged in.
 */
class OwnershipTest extends TestCase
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
        'app.Notebooks',
        'app.Notes',
        'app.Tags',
        'app.NotesTags',
        'app.Files',
    ];

    /**
     * Create Bob with one notebook, note and tag, and log him in.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->insert('Users', [
            'id' => 2,
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'password' => 'secret123',
            'active' => true,
        ]);
        $this->insert('Notebooks', ['id' => 2, 'user_id' => 2, 'title' => 'Bob']);
        $this->insert('Notes', ['id' => 2, 'user_id' => 2, 'notebook_id' => 2, 'title' => 'Bob', 'content' => 'Bob']);
        $this->insert('Tags', ['id' => 2, 'user_id' => 2, 'name' => 'Bob']);

        $this->sendJson($this->tokenFor(2));
    }

    /**
     * Save a record without going through the API.
     *
     * @param string $table The table name.
     * @param array<string, mixed> $data The fields.
     * @return void
     */
    private function insert(string $table, array $data): void
    {
        $table = $this->getTableLocator()->get($table);
        $table->saveOrFail($table->newEntity($data, ['accessibleFields' => ['*' => true]]));
    }

    /**
     * Valid data for creating each kind of record as Bob.
     *
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function newRecords(): array
    {
        return [
            'notebook' => ['Notebooks', ['title' => 'New']],
            'note' => ['Notes', ['notebook_id' => 2, 'title' => 'New', 'content' => 'New']],
            'tag' => ['Tags', ['name' => 'New']],
            'file' => ['Files', [
                'note_id' => 2,
                'original_name' => 'a.txt',
                'stored_name' => 'b.txt',
                'extension' => 'txt',
                'path' => 'uploads/b.txt',
                'mime_type' => 'text/plain',
                'size' => 10,
            ]],
        ];
    }

    /**
     * New records belong to the logged-in user.
     *
     * @param string $table The table name.
     * @param array<string, mixed> $data The fields to send.
     * @return void
     */
    #[DataProvider('newRecords')]
    public function testAddUsesOwnerFromToken(string $table, array $data): void
    {
        $this->post('/api/' . strtolower($table), (string)json_encode($data));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->newest($table)->get('user_id'));
    }

    /**
     * Bob can't create records in Alice's name.
     *
     * @param string $table The table name.
     * @param array<string, mixed> $data The fields to send.
     * @return void
     */
    #[DataProvider('newRecords')]
    public function testAddIgnoresUserId(string $table, array $data): void
    {
        $this->post('/api/' . strtolower($table), (string)json_encode($data + ['user_id' => 1]));

        $this->assertResponseCode(201);
        $this->assertSame(2, $this->newest($table)->get('user_id'));
    }

    /**
     * Bob can't give his note to Alice.
     *
     * @return void
     */
    public function testEditIgnoresUserId(): void
    {
        $this->patch('/api/notes/2', (string)json_encode(['title' => 'Changed', 'user_id' => 1]));

        $this->assertResponseCode(200);
        $note = $this->getTableLocator()->get('Notes')->get(2);
        $this->assertSame('Changed', $note->get('title'));
        $this->assertSame(2, $note->get('user_id'));
    }

    /**
     * The four kinds of records that have an owner.
     *
     * @return array<string, array{string}>
     */
    public static function tables(): array
    {
        return [
            'notebooks' => ['Notebooks'],
            'notes' => ['Notes'],
            'tags' => ['Tags'],
            'files' => ['Files'],
        ];
    }

    /**
     * Lists don't show Alice's records.
     *
     * @param string $table The table name.
     * @return void
     */
    #[DataProvider('tables')]
    public function testIndexShowsOnlyOwnRecords(string $table): void
    {
        $url = strtolower($table);
        $this->get("/api/$url");

        $this->assertResponseCode(200);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertNotContains(1, array_column($body[$url], 'user_id'));
        $this->assertSame(count($body[$url]), $body['pagination']['total']);
    }

    /**
     * Alice's records look like they don't exist.
     *
     * @param string $table The table name.
     * @return void
     */
    #[DataProvider('tables')]
    public function testViewSomeoneElses(string $table): void
    {
        $this->get('/api/' . strtolower($table) . '/1');

        $this->assertResponseCode(404);
    }

    /**
     * Bob can't change Alice's records.
     *
     * @param string $table The table name.
     * @return void
     */
    #[DataProvider('tables')]
    public function testEditSomeoneElses(string $table): void
    {
        $data = ['title' => 'Hacked', 'name' => 'Hacked', 'original_name' => 'Hacked'];
        $this->patch('/api/' . strtolower($table) . '/1', (string)json_encode($data));

        $this->assertResponseCode(404);
        $record = $this->getTableLocator()->get($table)->get(1);
        $this->assertNotContains('Hacked', $record->toArray());
    }

    /**
     * Bob can't delete Alice's records.
     *
     * @param string $table The table name.
     * @return void
     */
    #[DataProvider('tables')]
    public function testDeleteSomeoneElses(string $table): void
    {
        $this->delete('/api/' . strtolower($table) . '/1');

        $this->assertResponseCode(404);
        $this->assertTrue($this->getTableLocator()->get($table)->exists(['id' => 1]));
    }

    /**
     * Requests that try to link Bob's records to Alice's.
     *
     * @return array<string, array{string, string, array<string, mixed>, string}>
     */
    public static function linksToSomeoneElses(): array
    {
        $note = self::newRecords()['note'][1];
        $file = self::newRecords()['file'][1];

        return [
            'new note in her notebook' => ['POST', '/api/notes', ['notebook_id' => 1] + $note, 'notebook_id'],
            'move note to her notebook' => ['PATCH', '/api/notes/2', ['notebook_id' => 1], 'notebook_id'],
            'new note with her tag' => ['POST', '/api/notes', $note + ['tags' => ['_ids' => [1]]], 'tags'],
            'add her tag to a note' => ['PATCH', '/api/notes/2', ['tags' => ['_ids' => [1, 2]]], 'tags'],
            'new file on her note' => ['POST', '/api/files', ['note_id' => 1] + $file, 'note_id'],
        ];
    }

    /**
     * Bob can't use Alice's notebook, tag or note.
     *
     * @param string $method The HTTP method.
     * @param string $url The URL.
     * @param array<string, mixed> $data The fields to send.
     * @param string $field The field that should have an error.
     * @return void
     */
    #[DataProvider('linksToSomeoneElses')]
    public function testLinkToSomeoneElses(string $method, string $url, array $data, string $field): void
    {
        $this->_sendRequest($url, $method, (string)json_encode($data));

        $this->assertResponseCode(422);
        $body = json_decode((string)$this->_response->getBody(), true);
        $this->assertArrayHasKey($field, $body['errors']);
    }

    /**
     * Bob can use his own tag.
     *
     * @return void
     */
    public function testAddOwnTag(): void
    {
        $this->patch('/api/notes/2', (string)json_encode(['tags' => ['_ids' => [2]]]));

        $this->assertResponseCode(200);
        $note = $this->getTableLocator()->get('Notes')->get(2, contain: ['Tags']);
        $this->assertSame([2], array_column($note->get('tags'), 'id'));
    }

    /**
     * Bob can't change Alice's tag by sending it inside his own note.
     *
     * @return void
     */
    public function testNestedTagIsIgnored(): void
    {
        $this->patch('/api/notes/2', (string)json_encode(['tags' => [['id' => 1, 'name' => 'Hacked']]]));

        $this->assertResponseCode(200);
        $this->assertNotSame('Hacked', $this->getTableLocator()->get('Tags')->get(1)->get('name'));
        $this->assertSame(0, $this->getTableLocator()->get('NotesTags')->find()->where(['note_id' => 2])->count());
    }

    /**
     * A new tag inside a note is ignored too. It would have no owner.
     *
     * @return void
     */
    public function testNestedNewTagIsIgnored(): void
    {
        $this->patch('/api/notes/2', (string)json_encode(['tags' => [['name' => 'New']]]));

        $this->assertResponseCode(200);
        $this->assertSame(2, $this->getTableLocator()->get('Tags')->find()->count());
    }

    /**
     * Bob can't see Alice's account.
     *
     * @return void
     */
    public function testViewOtherUser(): void
    {
        $this->get('/api/users/1');

        $this->assertResponseCode(404);
    }

    /**
     * Bob can't change Alice's password and log in as her.
     *
     * @return void
     */
    public function testEditOtherUser(): void
    {
        $users = $this->getTableLocator()->get('Users');
        $password = $users->get(1)->get('password');

        $this->patch('/api/users/1', (string)json_encode(['password' => 'hacked123']));

        $this->assertResponseCode(404);
        $this->assertSame($password, $users->get(1)->get('password'));
    }

    /**
     * Bob can't delete Alice.
     *
     * @return void
     */
    public function testDeleteOtherUser(): void
    {
        $this->delete('/api/users/1');

        $this->assertResponseCode(404);
        $this->assertTrue($this->getTableLocator()->get('Users')->exists(['id' => 1]));
    }

    /**
     * Bob can only change his name, email and password.
     *
     * @return void
     */
    public function testEditYourselfIgnoresOtherFields(): void
    {
        $this->patch('/api/users/2', (string)json_encode([
            'name' => 'Bobby',
            'active' => false,
            'tags' => ['_ids' => [1]],
        ]));

        $this->assertResponseCode(200);
        $user = $this->getTableLocator()->get('Users')->get(2);
        $this->assertSame('Bobby', $user->get('name'));
        $this->assertTrue($user->get('active'));
        $this->assertSame(1, $this->getTableLocator()->get('Tags')->get(1)->get('user_id'));
    }

    /**
     * Nobody can list all users.
     *
     * @return void
     */
    public function testNoUserList(): void
    {
        $this->get('/api/users');

        $this->assertResponseCode(404);
    }

    /**
     * Accounts are created with POST /api/signup.
     *
     * @return void
     */
    public function testNoUserAdd(): void
    {
        $this->post('/api/users', (string)json_encode([
            'name' => 'Eve',
            'email' => 'eve@example.com',
            'password' => 'secret123',
        ]));

        $this->assertResponseCode(404);
        $this->assertSame(2, $this->getTableLocator()->get('Users')->find()->count());
    }

    /**
     * Get the record that was created last.
     *
     * @param string $table The table name.
     * @return \Cake\Datasource\EntityInterface
     */
    private function newest(string $table): EntityInterface
    {
        return $this->getTableLocator()->get($table)->find()->orderByDesc('id')->firstOrFail();
    }
}
