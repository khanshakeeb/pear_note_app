<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Base class for all REST API controllers.
 *
 * Every response is JSON, so the actions don't need template files.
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
