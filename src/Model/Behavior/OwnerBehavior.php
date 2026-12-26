<?php
declare(strict_types=1);

namespace App\Model\Behavior;

use Cake\ORM\Behavior;
use Cake\ORM\Query\SelectQuery;

/**
 * For tables where every record belongs to a user.
 */
class OwnerBehavior extends Behavior
{
    /**
     * Find only the records of one user: $table->find('ownedBy', userId: 1)
     *
     * @param \Cake\ORM\Query\SelectQuery $query The query.
     * @param int $userId The id of the owner.
     * @return \Cake\ORM\Query\SelectQuery
     */
    public function findOwnedBy(SelectQuery $query, int $userId): SelectQuery
    {
        return $query->where([$this->table()->aliasField('user_id') => $userId]);
    }
}
