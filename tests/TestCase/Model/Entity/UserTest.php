<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Entity;

use App\Model\Entity\User;
use Cake\TestSuite\TestCase;

/**
 * App\Model\Entity\User Test Case
 */
class UserTest extends TestCase
{
    /**
     * Passwords are never kept as plain text.
     *
     * @return void
     */
    public function testPasswordIsHashed(): void
    {
        $user = new User(['password' => 'secret123']);

        $this->assertNotSame('secret123', $user->password);
        $this->assertTrue(password_verify('secret123', $user->password));
    }

    /**
     * Secrets are left out of the JSON.
     *
     * @return void
     */
    public function testSecretsAreHidden(): void
    {
        $user = new User(['name' => 'Alice', 'password' => 'secret123', 'reset_password' => 'abc']);

        $this->assertSame(['name' => 'Alice'], $user->toArray());
    }
}
