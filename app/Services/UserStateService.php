<?php

namespace App\Services;

use App\Repositories\UserStateRepository;

class UserStateService
{
    public function __construct(
        protected UserStateRepository $userStateRepository
    ) {}

    public function getAll()
    {
        return $this->userStateRepository->getAll();
    }

    public function findById(int $id)
    {
        $userState = $this->userStateRepository->find($id);

        if (!$userState) {
            throw new \RuntimeException("UserState not found.");
        }

        return $userState;
    }

    public function create(array $data)
    {
        return $this->userStateRepository->create($data);
    }

    public function update(int $id, array $data)
    {
        $userState = $this->findById($id);
        return $this->userStateRepository->update($userState, $data);
    }
}
