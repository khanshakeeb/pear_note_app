<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Tags Controller
 *
 * @property \App\Model\Table\TagsTable $Tags
 */
class TagsController extends ApiController
{
    /**
     * List tags, one page at a time: GET /api/tags?page=1
     *
     * @return void
     */
    public function index(): void
    {
        $query = $this->Tags->find('ownedBy', userId: $this->userId())->contain(['Users']);
        $tags = $this->paginate($query);

        $this->respond([
            'tags' => $tags,
            'pagination' => [
                'page' => $tags->currentPage(),
                'pages' => $tags->pageCount(),
                'total' => $tags->totalCount(),
            ],
        ]);
    }

    /**
     * Show one tag: GET /api/tags/1
     *
     * @param string $id Tag id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(string $id): void
    {
        $tag = $this->Tags->get($id, 'ownedBy', contain: ['Users', 'Notes'], userId: $this->userId());

        $this->respond(['tag' => $tag]);
    }

    /**
     * Create a tag: POST /api/tags
     *
     * @return void
     */
    public function add(): void
    {
        $tag = $this->Tags->newEntity($this->request->getData());
        $tag->user_id = $this->userId();

        if ($this->Tags->save($tag)) {
            $this->respond(['tag' => $tag], 201);
        } else {
            $this->respond(['errors' => $tag->getErrors()], 422);
        }
    }

    /**
     * Update a tag: PUT or PATCH /api/tags/1
     *
     * @param string $id Tag id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(string $id): void
    {
        $tag = $this->Tags->get($id, 'ownedBy', contain: ['Notes'], userId: $this->userId());
        $tag = $this->Tags->patchEntity($tag, $this->request->getData());

        if ($this->Tags->save($tag)) {
            $this->respond(['tag' => $tag]);
        } else {
            $this->respond(['errors' => $tag->getErrors()], 422);
        }
    }

    /**
     * Delete a tag: DELETE /api/tags/1
     *
     * @param string $id Tag id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(string $id): void
    {
        $tag = $this->Tags->get($id, 'ownedBy', userId: $this->userId());
        $this->Tags->deleteOrFail($tag);

        $this->respond(['message' => 'The tag has been deleted.']);
    }
}
