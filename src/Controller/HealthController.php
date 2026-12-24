<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Datasource\ConnectionManager;
use Cake\Http\Response;
use Exception;

/**
 * Health Controller
 *
 * Open /health to check that the app and its database are working.
 */
class HealthController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response JSON with status 200 (healthy) or 503 (database is down)
     */
    public function index(): Response
    {
        $databaseOk = $this->isDatabaseOk();

        $result = [
            'status' => $databaseOk ? 'ok' : 'error',
            'app' => 'ok',
            'database' => $databaseOk ? 'ok' : 'error',
        ];

        return $this->response
            ->withType('application/json')
            ->withStatus($databaseOk ? 200 : 503)
            ->withStringBody((string)json_encode($result));
    }

    /**
     * Run a tiny query to see if the database answers.
     *
     * @return bool
     */
    private function isDatabaseOk(): bool
    {
        try {
            ConnectionManager::get('default')->execute('SELECT 1');

            return true;
        } catch (Exception) {
            return false;
        }
    }
}
