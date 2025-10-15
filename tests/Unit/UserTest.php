<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserState;
//use PHPUnit\Framework\TestCase;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function shouldThrowAndAssert($should, $exceptionType, $assertions)
    {
        try {
            $should->__invoke();
            $this->fail();
        } catch (\Exception $exception) {
            $this->assertEquals($exceptionType, get_class($exception));
            $assertions->__invoke($exception);
        }
    }


    public function test_user_can_be_verified()
    {
        $users = [];

        $user = User::at('user@example.com', '12345678');
        $user->register($users);

        $user->verify();

        $this->assertTrue($user->authenticate('user@example.com', '12345678'));
    }


    public function test_cannot_register_duplicate_email()
    {
        $users = [];

        $user1 = User::at('user@example.com', '12345678');
        $user1->register($users);

        $this->shouldThrowAndAssert(
            function () use (&$users) {
                $user2 = User::at('user@example.com', '87654321');
                $user2->register($users);
            },
            \RuntimeException::class,
            function ($exception) use (&$users) {
                $this->assertEquals(1, count($users));
            }
        );
    }



}
