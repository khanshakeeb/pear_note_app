<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use Cake\Http\Exception\NotFoundException;

/**
 * Users Controller
 *
 * You can only see and change your own account. To create one, see AuthController.
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends ApiController
{
    /**
     * Show your account: GET /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Http\Exception\NotFoundException When it's not your account.
     */
    public function view(string $id): void
    {
        $user = $this->getMyAccount($id, ['Files', 'Notebooks', 'Notes', 'Tags']);

        $this->respond(['user' => $user]);
    }

    /**
     * Update your account: PUT or PATCH /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Http\Exception\NotFoundException When it's not your account.
     */
    public function edit(string $id): void
    {
        $user = $this->getMyAccount($id);

        // Only accept these fields, the same as signup
        $user = $this->Users->patchEntity($user, $this->request->getData(), [
            'fields' => ['name', 'email', 'password'],
        ]);

        if ($this->Users->save($user)) {
            $this->respond(['user' => $user]);
        } else {
            $this->respond(['errors' => $user->getErrors()], 422);
        }
    }

    /**
     * Delete your account: DELETE /api/users/1
     *
     * @param string $id User id.
     * @return void
     * @throws \Cake\Http\Exception\NotFoundException When it's not your account.
     */
    public function delete(string $id): void
    {
        $user = $this->getMyAccount($id);
        $this->Users->deleteOrFail($user);

        $this->respond(['message' => 'The user has been deleted.']);
    }

    /**
     * Get the account of the logged-in user. Any other id gives a 404.
     *
     * @param string $id User id.
     * @param array<string> $contain The associated records to load.
     * @return \App\Model\Entity\User
     * @throws \Cake\Http\Exception\NotFoundException When it's not your account.
     */
    private function getMyAccount(string $id, array $contain = []): User
    {
        if ((int)$id !== $this->userId()) {
            throw new NotFoundException('User not found.');
        }

        return $this->Users->get($this->userId(), contain: $contain);
    }
}
