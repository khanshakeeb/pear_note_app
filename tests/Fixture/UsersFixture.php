<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

/**
 * UsersFixture
 */
class UsersFixture extends TestFixture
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
                'name' => 'Lorem ipsum dolor sit amet',
                'email' => 'user@example.com',
                'password' => password_hash('secret123', PASSWORD_DEFAULT),
                'active' => 1,
                'reset_password' => 'Lorem ipsum dolor sit amet',
                'last_login' => 1798027664,
                'created' => '2026-12-23 12:07:44',
                'modified' => '2026-12-23 12:07:44',
            ],
        ];
        parent::init();
    }
}
