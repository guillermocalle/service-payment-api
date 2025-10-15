<?php

namespace Tests\Unit;

use App\Models\UserState;
use PHPUnit\Framework\TestCase;

class UserStateTest extends TestCase
{
    public function test_create_user()
    {
        $user = UserState::at('inactive');

        $this->assertEquals('inactive', $user->getName());
    }
}
