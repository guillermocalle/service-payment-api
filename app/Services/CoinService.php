<?php

namespace App\Services;

use App\Repositories\CoinRepository;

class CoinService
{
    protected $coinRepository;

    public function __construct(CoinRepository $coinRepository)
    {
        $this->coinRepository = $coinRepository;
    }

    public function getAllCoins()
    {
        return $this->coinRepository->getAll();
    }

    public function getCoinById($id)
    {
        return $this->coinRepository->find($id);
    }

    public function createCoin(array $data)
    {
        return $this->coinRepository->create($data);
    }

    public function updateCoin($id, array $data)
    {
        return $this->coinRepository->update($id, $data);
    }

}
