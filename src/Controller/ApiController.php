<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Base class for all REST API controllers.
 *
 * Every response is JSON, so the actions don't need template files.
 * Every action needs a logged-in user, unless the controller allows it without one.
 *
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 */
abstract class ApiController extends AppController
{
    /**
     * Initialization hook method.
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->viewBuilder()->setClassName('Json');

        // Without a valid token, the request stops here with a 401
        $this->loadComponent('Authentication.Authentication', [
            'unauthenticatedMessage' => 'Please log in and send a valid token.',
        ]);
    }

    /**
     * Get the id of the logged-in user.
     *
     * @return int
     */
    protected function userId(): int
    {
        return (int)$this->Authentication->getIdentityData('id');
    }

    /**
     * Send data as JSON.
     *
     * @param array<string, mixed> $data The data to send.
     * @param int $status The HTTP status code.
     * @return void
     */
    protected function respond(array $data, int $status = 200): void
    {
        $this->response = $this->response->withStatus($status);
        $this->set($data);
        $this->viewBuilder()->setOption('serialize', array_keys($data));
    }
}
