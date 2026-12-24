<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Notebooks Model
 *
 * @property \App\Model\Table\UsersTable&\Cake\ORM\Association\BelongsTo $Users
 * @property \App\Model\Table\NotesTable&\Cake\ORM\Association\HasMany $Notes
 * @method \App\Model\Entity\Notebook newEmptyEntity()
 * @method \App\Model\Entity\Notebook newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\Notebook> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\Notebook get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\Notebook findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\Notebook patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\Notebook> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\Notebook|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\Notebook saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\Notebook>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Notebook>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Notebook>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Notebook> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Notebook>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Notebook>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\Notebook>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\Notebook> deleteManyOrFail(iterable $entities, array $options = [])
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class NotebooksTable extends Table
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

        $this->setTable('notebooks');
        $this->setDisplayField('title');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('Notes', [
            'foreignKey' => 'notebook_id',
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
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');

        $validator
            ->scalar('title')
            ->maxLength('title', 255)
            ->requirePresence('title', 'create')
            ->notEmptyString('title');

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
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
