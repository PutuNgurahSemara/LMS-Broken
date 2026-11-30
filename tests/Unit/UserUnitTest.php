<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

class UserUnitTest extends TestCase
{
    public function test_user_has_dosen_role(): void
    {
        $user = User::factory()->make([
            'name' => 'Dr. Bambang',
            'role' => 'dosen',
        ]);

        $this->assertSame('dosen', $user->role);
    }
}
