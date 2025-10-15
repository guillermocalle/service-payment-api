<?php

namespace App\Repositories;

use App\Models\Coin;
use App\Models\Service;

class ServiceRepository
{
    protected Service $model;
    protected CoinRepository $coinRepository;

    public function __construct(Service $model, CoinRepository $coinRepository)
    {
        $this->model = $model;
        $this->coinRepository = $coinRepository;
    }

    public function getAll()
    {
        return $this->model->getAllServices();
    }

    public function find(int $id)
    {
        return $this->model->getServiceById($id);
    }


    public function create(array $data)
    {
        $coin = $this->coinRepository->find($data['coin']['id']);

        return $this->model->createService(
            $data['name'],
            $data['price'],
            $coin
        );
    }

    public function update($id, array $data)
    {
        $service = $this->find($id);
        $coin = $this->coinRepository->find($data['coin']['id']);
        //return $service->updateService($data['name'], $data['price'], $coin);
        return $this->model->updateService($data['name'], $data['price'], $coin);
    }

}
