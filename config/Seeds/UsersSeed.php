<?php
declare(strict_types=1);

use Faker\Factory;
use Migrations\BaseSeed;

/**
 * Users seed.
 */
class UsersSeed extends BaseSeed
{
    /**
     * Run Method.
     *
     * Write your database seeder using this method.
     *
     * More information on writing seeds is available here:
     * https://book.cakephp.org/migrations/4/en/seeding.html
     *
     * @return void
     */
    public function run(): void
    {
        $faker = Factory::create();
        $now = date('Y-m-d H:i:s');
        // Every demo user has the password "secret123"
        $password = password_hash('secret123', PASSWORD_DEFAULT);

        $data = [];
        for ($i = 0; $i < 10; $i++) {
            $data[] = [
                'name' => $faker->name(),
                'email' => $faker->unique()->safeEmail(),
                'password' => $password,
                'active' => true,
                'created' => $now,
                'modified' => $now,
            ];
        }

        $table = $this->table('users');
        $table->insert($data)->save();
    }
}
