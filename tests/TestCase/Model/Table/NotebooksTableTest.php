<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\NotebooksTable;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Table\NotebooksTable Test Case
 */
class NotebooksTableTest extends TestCase
{
    /**
     * Test subject
     *
     * @var \App\Model\Table\NotebooksTable
     */
    protected $Notebooks;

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
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config = $this->getTableLocator()->exists('Notebooks') ? [] : ['className' => NotebooksTable::class];
        $this->Notebooks = $this->getTableLocator()->get('Notebooks', $config);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->Notebooks);

        parent::tearDown();
    }

    /**
     * Test validationDefault method
     *
     * @return void
     * @link \App\Model\Table\NotebooksTable::validationDefault()
     */
    public function testValidationDefault(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test buildRules method
     *
     * @return void
     * @link \App\Model\Table\NotebooksTable::buildRules()
     */
    public function testBuildRules(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
