<?php
declare(strict_types=1);

use Faker\Factory;
use Migrations\BaseSeed;

/**
 * Tags seed.
 */
class TagsSeed extends BaseSeed
{
    /**
     * Seeds that must run before this one, because of the foreign keys.
     *
     * @return array<string>
     */
    public function getDependencies(): array
    {
        return [
            'UsersSeed',
        ];
    }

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
        $users = $this->fetchAll('SELECT id FROM users');

        // 3 tags for each user
        $data = [];
        foreach ($users as $user) {
            for ($i = 0; $i < 3; $i++) {
                $data[] = [
                    'user_id' => $user['id'],
                    'name' => $faker->unique()->word(),
                    'created' => $now,
                ];
            }
        }

        $table = $this->table('tags');
        $table->insert($data)->save();
    }
}
