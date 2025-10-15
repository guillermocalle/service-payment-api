<?php

namespace App\Repositories;

use App\Models\UserState;

class UserStateRepository
{
    public function getAll()
    {
        return UserState::all();
    }

    public function find(int $id)
    {
        return UserState::findOrFail($id);
    }

    public function create(array $data)
    {
        return UserState::create($data);
    }

    public function update($id, array $data)
    {
        $userState = $this->find($id);
        $userState->update($data);
        return $userState;
    }
}
