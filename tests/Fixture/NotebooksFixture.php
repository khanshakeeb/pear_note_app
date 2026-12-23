<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * NotebooksFixture
 */
class NotebooksFixture extends TestFixture
{
    /**
     * Init method
     *
     * @return void
     */
    public function init(): void
    {
        $this->records = [
            [
                'id' => 1,
                'user_id' => 1,
                'title' => 'Lorem ipsum dolor sit amet',
                'created' => '2026-12-23 12:07:44',
                'modified' => '2026-12-23 12:07:44',
            ],
        ];
        parent::init();
    }
}
