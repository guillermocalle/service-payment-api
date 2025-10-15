<?php

namespace App\Repositories;

use App\Models\Coin;

class CoinRepository
{
    protected Coin $model;

    public function __construct(Coin $model)
    {
        $this->model = $model;
    }

    public function getAll()
    {
        $coins = new Coin();
        return $coins->getAllCoins();
    }

    public function find(int $id)
    {
        return $this->model->getCoinById($id);
    }

    public function create(array $data)
    {
        $coin = new Coin();
        return $coin->createCoin($data['name']);
    }

    public function update($id, array $data)
    {
        $coin = (new Coin())->getCoinById($id);
        return $coin->updateCoin($data['name']);
    }

}
