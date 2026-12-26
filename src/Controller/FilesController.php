<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Files Controller
 *
 * @property \App\Model\Table\FilesTable $Files
 */
class FilesController extends ApiController
{
    /**
     * List files, one page at a time: GET /api/files?page=1
     *
     * @return void
     */
    public function index(): void
    {
        $query = $this->Files->find('ownedBy', userId: $this->userId())->contain(['Notes', 'Users']);
        $files = $this->paginate($query);

        $this->respond([
            'files' => $files,
            'pagination' => [
                'page' => $files->currentPage(),
                'pages' => $files->pageCount(),
                'total' => $files->totalCount(),
            ],
        ]);
    }

    /**
     * Show one file: GET /api/files/1
     *
     * @param string $id File id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(string $id): void
    {
        $file = $this->Files->get($id, 'ownedBy', contain: ['Notes', 'Users'], userId: $this->userId());

        $this->respond(['file' => $file]);
    }

    /**
     * Create a file: POST /api/files
     *
     * @return void
     */
    public function add(): void
    {
        $file = $this->Files->newEntity($this->request->getData());
        $file->user_id = $this->userId();

        if ($this->Files->save($file)) {
            $this->respond(['file' => $file], 201);
        } else {
            $this->respond(['errors' => $file->getErrors()], 422);
        }
    }

    /**
     * Update a file: PUT or PATCH /api/files/1
     *
     * @param string $id File id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(string $id): void
    {
        $file = $this->Files->get($id, 'ownedBy', userId: $this->userId());
        $file = $this->Files->patchEntity($file, $this->request->getData());

        if ($this->Files->save($file)) {
            $this->respond(['file' => $file]);
        } else {
            $this->respond(['errors' => $file->getErrors()], 422);
        }
    }

    /**
     * Delete a file: DELETE /api/files/1
     *
     * @param string $id File id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(string $id): void
    {
        $file = $this->Files->get($id, 'ownedBy', userId: $this->userId());
        $this->Files->deleteOrFail($file);

        $this->respond(['message' => 'The file has been deleted.']);
    }
}
