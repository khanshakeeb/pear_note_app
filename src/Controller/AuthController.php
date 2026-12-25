<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\User;
use Cake\I18n\DateTime;
use Cake\Utility\Security;
use Firebase\JWT\JWT;

/**
 * Auth Controller
 *
 * Sign up and log in.
 */
class AuthController extends ApiController
{
    /**
     * How long a token works, in seconds: 1 hour.
     */
    private const TOKEN_LIFETIME = 3600;

    /**
     * Initialization hook method.
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        // You can't have a token yet when you sign up or log in
        $this->Authentication->allowUnauthenticated(['signup', 'login']);
    }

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

    /**
     * Log in and get a token: POST /api/login
     *
     * The email and password are checked in Application::getAuthenticationService().
     *
     * @return void
     */
    public function login(): void
    {
        $result = $this->request->getAttribute('authenticationResult');

        if (!$result->isValid()) {
            $this->respond(['message' => 'Invalid email or password.'], 401);

            return;
        }

        $user = $result->getData();
        $user->last_login = DateTime::now();
        $this->fetchTable('Users')->saveOrFail($user);

        $this->respond(['token' => $this->createToken($user), 'user' => $user]);
    }

    /**
     * Create a signed token that says who the user is.
     *
     * Anyone can read what is inside a token, so never put secrets in it.
     *
     * @param \App\Model\Entity\User $user The user who logged in.
     * @return string
     */
    private function createToken(User $user): string
    {
        $now = time();

        return JWT::encode([
            'sub' => (string)$user->id, // subject: who the token is for
            'iat' => $now, // issued at
            'exp' => $now + self::TOKEN_LIFETIME, // expires at
        ], Security::getSalt(), 'HS256');
    }
}
