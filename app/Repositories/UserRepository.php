<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\UserState;

class UserRepository
{
    public function findByEmail($email)
    {
        //return User::with('state')->find($email);
        //
        return User::with('userState')->where('email', $email)->first();

        //return User::with('state')->get();

    }

    public function save(User $user)
    {
        $user->save();
        return $user;
    }

    // email verification
    public function findById(int $id)
    {
        return User::findOrFail($id);
    }

    public function updateStateToActive(User $user): void
    {
        $activeState = UserState::where('name', UserState::ACTIVE)->first();
        $user->user_state_id = $activeState->id;
        $user->save();
    }

}
