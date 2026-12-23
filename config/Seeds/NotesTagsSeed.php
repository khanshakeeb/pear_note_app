<?php
declare(strict_types=1);

use Faker\Factory;
use Migrations\BaseSeed;

/**
 * NotesTags seed.
 */
class NotesTagsSeed extends BaseSeed
{
    /**
     * Seeds that must run before this one, because of the foreign keys.
     *
     * @return array<string>
     */
    public function getDependencies(): array
    {
        return [
            'NotesSeed',
            'TagsSeed',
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
        $notes = $this->fetchAll('SELECT id, user_id FROM notes');
        $tags = $this->fetchAll('SELECT id, user_id FROM tags');

        // Group the tag ids by user, so a note only gets its own user's tags
        $tagIds = [];
        foreach ($tags as $tag) {
            $tagIds[$tag['user_id']][] = $tag['id'];
        }

        // 2 different tags for each note
        $data = [];
        foreach ($notes as $note) {
            foreach ($faker->randomElements($tagIds[$note['user_id']], 2) as $tagId) {
                $data[] = [
                    'note_id' => $note['id'],
                    'tag_id' => $tagId,
                ];
            }
        }

        $table = $this->table('notes_tags');
        $table->insert($data)->save();
    }
}
