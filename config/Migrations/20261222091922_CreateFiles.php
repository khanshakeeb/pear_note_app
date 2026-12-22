<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateFiles extends BaseMigration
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
        $table = $this->table('files');
        $table->addColumn('original_name', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => false,
        ]);
        $table->addColumn('stored_name', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => false,
        ]);
        $table->addColumn('extension', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => false,
        ]);
        $table->addColumn('path', 'text', [
            'default' => null,
            'null' => false,
        ]);
        $table->addColumn('mime_type', 'string', [
            'default' => null,
            'limit' => 255,
            'null' => false,
        ]);
        $table->addColumn('size', 'biginteger', [
            'default' => null,
            'limit' => 20,
            'null' => false,
        ]);
        $table->addColumn('created', 'timestamp', [
            'default' => null,
            'null' => false,
        ]);
        $table->addColumn('modified', 'timestamp', [
            'default' => null,
            'null' => false,
        ]);
        $table->addColumn('note_id', 'integer', [
            'default' => null,
            'limit' => 11,
            'null' => false,
        ]);
        $table->addColumn('user_id', 'integer', [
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
                ->setName('fk_files_note_id')
        );
        $table->addForeignKey(
            $this->foreignKey('user_id')
                ->setReferencedTable('users')
                ->setReferencedColumns('id')
                ->setOnDelete('CASCADE')
                ->setOnUpdate('CASCADE')
                ->setName('fk_files_user_id')
        );
        $table->create();
    }
}
