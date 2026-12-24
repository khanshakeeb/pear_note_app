<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Users Controller
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends ApiController
{
    /**
     * List users, one page at a time: GET /api/users?page=1
     *
     * @return void
     */
    public function index(): void
    {
        $users = $this->paginate($this->Users->find());

        $this->respond([
            'users' => $users,
            'pagination' => [
                'page' => $users->currentPage(),
                'pages' => $users->pageCount(),
                'total' => $users->totalCount(),
            ],
        ]);
    }

    /**
     * Show one user: GET /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(string $id): void
    {
        $user = $this->Users->get($id, contain: ['Files', 'Notebooks', 'Notes', 'Tags']);

        $this->respond(['user' => $user]);
    }

    /**
     * Create a user: POST /api/users
     *
     * @return void
     */
    public function add(): void
    {
        $user = $this->Users->newEntity($this->request->getData());

        if ($this->Users->save($user)) {
            $this->respond(['user' => $user], 201);
        } else {
            $this->respond(['errors' => $user->getErrors()], 422);
        }
    }

    /**
     * Update a user: PUT or PATCH /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(string $id): void
    {
        $user = $this->Users->get($id);
        $user = $this->Users->patchEntity($user, $this->request->getData());

        if ($this->Users->save($user)) {
            $this->respond(['user' => $user]);
        } else {
            $this->respond(['errors' => $user->getErrors()], 422);
        }
    }

    /**
     * Delete a user: DELETE /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(string $id): void
    {
        $user = $this->Users->get($id);
        $this->Users->deleteOrFail($user);

        $this->respond(['message' => 'The user has been deleted.']);
    }
}
