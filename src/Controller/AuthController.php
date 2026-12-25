<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Auth Controller
 *
 * Sign up and log in.
 */
class AuthController extends ApiController
{
    /**
     * Create an account: POST /api/signup
     *
     * @return void
     */
    public function signup(): void
    {
        $users = $this->fetchTable('Users');

        // Only accept these fields, so nobody can set "active" for example
        $user = $users->newEntity($this->request->getData(), [
            'fields' => ['name', 'email', 'password'],
        ]);

        if ($users->save($user)) {
            $this->respond(['user' => $user], 201);
        } else {
            $this->respond(['errors' => $user->getErrors()], 422);
        }
    }
}
