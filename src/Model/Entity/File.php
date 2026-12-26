<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * File Entity
 *
 * @property int $id
 * @property string $original_name
 * @property string $stored_name
 * @property string $extension
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property int $note_id
 * @property int $user_id
 *
 * @property \App\Model\Entity\Note $note
 * @property \App\Model\Entity\User $user
 */
class File extends Entity
{
    /**
     * Fields that can be mass assigned using newEntity() or patchEntity().
     *
     * user_id is not in the list on purpose: the controller sets the owner.
     *
     * Note that when '*' is set to true, this allows all unspecified fields to
     * be mass assigned. For security purposes, it is advised to set '*' to false
     * (or remove it), and explicitly make individual fields accessible as needed.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'original_name' => true,
        'stored_name' => true,
        'extension' => true,
        'path' => true,
        'mime_type' => true,
        'size' => true,
        'created' => true,
        'modified' => true,
        'note_id' => true,
    ];
}
