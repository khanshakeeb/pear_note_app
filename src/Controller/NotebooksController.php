<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Notebooks Controller
 *
 * @property \App\Model\Table\NotebooksTable $Notebooks
 */
class NotebooksController extends ApiController
{
    /**
     * List notebooks, one page at a time: GET /api/notebooks?page=1
     *
     * @return void
     */
    public function index(): void
    {
        $query = $this->Notebooks->find('ownedBy', userId: $this->userId())->contain(['Users']);
        $notebooks = $this->paginate($query);

        $this->respond([
            'notebooks' => $notebooks,
            'pagination' => [
                'page' => $notebooks->currentPage(),
                'pages' => $notebooks->pageCount(),
                'total' => $notebooks->totalCount(),
            ],
        ]);
    }

    /**
     * Show one notebook: GET /api/notebooks/1
     *
     * @param string $id Notebook id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(string $id): void
    {
        $notebook = $this->Notebooks->get($id, 'ownedBy', contain: ['Users', 'Notes'], userId: $this->userId());

        $this->respond(['notebook' => $notebook]);
    }

    /**
     * Create a notebook: POST /api/notebooks
     *
     * @return void
     */
    public function add(): void
    {
        $notebook = $this->Notebooks->newEntity($this->request->getData());
        $notebook->user_id = $this->userId();

        if ($this->Notebooks->save($notebook)) {
            $this->respond(['notebook' => $notebook], 201);
        } else {
            $this->respond(['errors' => $notebook->getErrors()], 422);
        }
    }

    /**
     * Update a notebook: PUT or PATCH /api/notebooks/1
     *
     * @param string $id Notebook id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(string $id): void
    {
        $notebook = $this->Notebooks->get($id, 'ownedBy', userId: $this->userId());
        $notebook = $this->Notebooks->patchEntity($notebook, $this->request->getData());

        if ($this->Notebooks->save($notebook)) {
            $this->respond(['notebook' => $notebook]);
        } else {
            $this->respond(['errors' => $notebook->getErrors()], 422);
        }
    }

    /**
     * Delete a notebook: DELETE /api/notebooks/1
     *
     * @param string $id Notebook id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(string $id): void
    {
        $notebook = $this->Notebooks->get($id, 'ownedBy', userId: $this->userId());
        $this->Notebooks->deleteOrFail($notebook);

        $this->respond(['message' => 'The notebook has been deleted.']);
    }
}
