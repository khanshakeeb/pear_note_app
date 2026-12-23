<?php
declare(strict_types=1);

use Faker\Factory;
use Migrations\BaseSeed;

/**
 * Notes seed.
 */
class NotesSeed extends BaseSeed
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
            'NotebooksSeed',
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
        $notebooks = $this->fetchAll('SELECT id, user_id FROM notebooks');

        // 3 notes in each notebook, owned by the notebook's user
        $data = [];
        foreach ($notebooks as $notebook) {
            for ($i = 0; $i < 3; $i++) {
                $data[] = [
                    'user_id' => $notebook['user_id'],
                    'notebook_id' => $notebook['id'],
                    'title' => $faker->sentence(4),
                    'content' => $faker->paragraph(),
                    'created' => $now,
                    'modified' => $now,
                ];
            }
        }

        $table = $this->table('notes');
        $table->insert($data)->save();
    }
}
