<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Notes Controller
 *
 * @property \App\Model\Table\NotesTable $Notes
 */
class NotesController extends ApiController
{
    /**
     * Choose tags by id: "tags": {"_ids": [1, 2]}. Clients can't create or change tags here.
     */
    private const SAVE_OPTIONS = ['associated' => ['Tags' => ['onlyIds' => true]]];

    /**
     * List notes, one page at a time: GET /api/notes?page=1
     *
     * @return void
     */
    public function index(): void
    {
        $query = $this->Notes->find('ownedBy', userId: $this->userId())->contain(['Users', 'Notebooks']);
        $notes = $this->paginate($query);

        $this->respond([
            'notes' => $notes,
            'pagination' => [
                'page' => $notes->currentPage(),
                'pages' => $notes->pageCount(),
                'total' => $notes->totalCount(),
            ],
        ]);
    }

    /**
     * Show one note: GET /api/notes/1
     *
     * @param string $id Note id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(string $id): void
    {
        $contain = ['Users', 'Notebooks', 'Tags', 'Files'];
        $note = $this->Notes->get($id, 'ownedBy', contain: $contain, userId: $this->userId());

        $this->respond(['note' => $note]);
    }

    /**
     * Create a note: POST /api/notes
     *
     * @return void
     */
    public function add(): void
    {
        $note = $this->Notes->newEntity($this->request->getData(), self::SAVE_OPTIONS);
        $note->user_id = $this->userId();

        if ($this->Notes->save($note)) {
            $this->respond(['note' => $note], 201);
        } else {
            $this->respond(['errors' => $note->getErrors()], 422);
        }
    }

    /**
     * Update a note: PUT or PATCH /api/notes/1
     *
     * @param string $id Note id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(string $id): void
    {
        $note = $this->Notes->get($id, 'ownedBy', contain: ['Tags'], userId: $this->userId());
        $note = $this->Notes->patchEntity($note, $this->request->getData(), self::SAVE_OPTIONS);

        if ($this->Notes->save($note)) {
            $this->respond(['note' => $note]);
        } else {
            $this->respond(['errors' => $note->getErrors()], 422);
        }
    }

    /**
     * Delete a note: DELETE /api/notes/1
     *
     * @param string $id Note id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(string $id): void
    {
        $note = $this->Notes->get($id, 'ownedBy', userId: $this->userId());
        $this->Notes->deleteOrFail($note);

        $this->respond(['message' => 'The note has been deleted.']);
    }
}
