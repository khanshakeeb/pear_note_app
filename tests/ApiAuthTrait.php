<?php
declare(strict_types=1);

namespace App\Test;

use Cake\Utility\Security;
use Firebase\JWT\JWT;

/**
 * Helpers for testing the API. Use it together with IntegrationTestTrait.
 */
trait ApiAuthTrait
{
    /**
     * Send the next request as JSON, with a token if there is one.
     *
     * CakePHP forgets the headers after each request, so call this before every request.
     *
     * @param string|null $token The JWT to send.
     * @return void
     */
    protected function sendJson(?string $token = null): void
    {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $this->configRequest(['headers' => $headers]);
    }

    /**
     * Make a token without logging in.
     *
     * @param int $userId The user the token is for.
     * @param int $lifetime Seconds until it expires. Use a negative number for an expired token.
     * @return string
     */
    protected function tokenFor(int $userId = 1, int $lifetime = 3600): string
    {
        $now = time();

        return JWT::encode([
            'sub' => (string)$userId,
            'iat' => $now,
            'exp' => $now + $lifetime,
        ], Security::getSalt(), 'HS256');
    }
}
