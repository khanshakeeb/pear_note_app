<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\HealthController Test Case
 *
 * @link \App\Controller\HealthController
 */
class HealthControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * The database answers, so the app is healthy.
     *
     * @return void
     * @link \App\Controller\HealthController::index()
     */
    public function testIndexHealthy(): void
    {
        $this->get('/health');

        $this->assertResponseCode(200);
        $this->assertContentType('application/json');
        $this->assertResponseEquals('{"status":"ok","app":"ok","database":"ok"}');
    }

    /**
     * The database can't be reached, so the app is not healthy.
     *
     * @return void
     * @link \App\Controller\HealthController::index()
     */
    public function testIndexDatabaseDown(): void
    {
        // Nothing listens on port 1, so connecting fails
        ConnectionManager::setConfig('broken', [
            'className' => Connection::class,
            'driver' => Mysql::class,
            'host' => '127.0.0.1',
            'port' => 1,
        ]);
        ConnectionManager::alias('broken', 'default');

        try {
            $this->get('/health');
        } finally {
            ConnectionManager::alias('test', 'default');
            ConnectionManager::drop('broken');
        }

        $this->assertResponseCode(503);
        $this->assertResponseEquals('{"status":"error","app":"ok","database":"error"}');
    }
}
