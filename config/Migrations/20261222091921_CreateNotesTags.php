<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateNotesTags extends BaseMigration
{
    /**
     * Change Method.
     *
     * More information on this method is available here:
     * https://book.cakephp.org/migrations/4/en/migrations.html#the-change-method
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('notes_tags');
        $table->addColumn('note_id', 'integer', [
            'default' => null,
            'limit' => 11,
            'null' => false,
        ]);
        $table->addColumn('tag_id', 'integer', [
            'default' => null,
            'limit' => 11,
            'null' => false,
        ]);
        $table->addForeignKey(
            $this->foreignKey('note_id')
                ->setReferencedTable('notes')
                ->setReferencedColumns('id')
                ->setOnDelete('CASCADE')
                ->setOnUpdate('CASCADE')
                ->setName('fk_notes_tags_note_id')
        );
        $table->addForeignKey(
            $this->foreignKey('tag_id')
                ->setReferencedTable('tags')
                ->setReferencedColumns('id')
                ->setOnDelete('CASCADE')
                ->setOnUpdate('CASCADE')
                ->setName('fk_notes_tags_tag_id')
        );
        $table->create();
    }
}
