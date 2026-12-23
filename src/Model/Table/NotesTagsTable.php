<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * NotesTags Model
 *
 * @property \App\Model\Table\NotesTable&\Cake\ORM\Association\BelongsTo $Notes
 * @property \App\Model\Table\TagsTable&\Cake\ORM\Association\BelongsTo $Tags
 *
 * @method \App\Model\Entity\NotesTag newEmptyEntity()
 * @method \App\Model\Entity\NotesTag newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\NotesTag> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\NotesTag get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\NotesTag findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\NotesTag patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\NotesTag> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\NotesTag|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\NotesTag saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\NotesTag>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NotesTag>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NotesTag>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NotesTag> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NotesTag>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NotesTag>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\NotesTag>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\NotesTag> deleteManyOrFail(iterable $entities, array $options = [])
 */
class NotesTagsTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('notes_tags');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('Notes', [
            'foreignKey' => 'note_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Tags', [
            'foreignKey' => 'tag_id',
            'joinType' => 'INNER',
        ]);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('note_id')
            ->notEmptyString('note_id');

        $validator
            ->integer('tag_id')
            ->notEmptyString('tag_id');

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['note_id'], 'Notes'), ['errorField' => 'note_id']);
        $rules->add($rules->existsIn(['tag_id'], 'Tags'), ['errorField' => 'tag_id']);

        return $rules;
    }
}
