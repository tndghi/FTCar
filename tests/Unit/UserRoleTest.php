<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    /** UC-07 | TC-07-09: isAdmin() đúng với role admin */
    public function test_is_admin_returns_true_for_admin_role(): void
    {
        $user = new User();
        $user->role = 'admin';

        $this->assertTrue($user->isAdmin());
    }

    /** UC-07 | TC-07-10: isAdmin() sai với role customer */
    public function test_is_admin_returns_false_for_customer_role(): void
    {
        $user = new User();
        $user->role = 'customer';

        $this->assertFalse($user->isAdmin());
    }
}