<?php

namespace App\Services;

use App\Repositories\ServiceRepository;

class ServiceService
{
    protected $serviceRepository;
    protected $paymentMonthService;
    protected $coinService;

    public function __construct(ServiceRepository $serviceRepository, PaymentMonthService $paymentMonthService, CoinService $coinService)
    {
        $this->serviceRepository = $serviceRepository;
        $this->paymentMonthService = $paymentMonthService;
        $this->coinService = $coinService;
    }

    public function getAllServices()
    {
        return $this->serviceRepository->getAll();
    }

    public function getServiceById(int $id)
    {
        return $this->serviceRepository->find($id);
    }

    public function createService(array $data)
    {
        return $this->serviceRepository->create($data);
    }

    public function updateService(int $id, array $data)
    {
        return $this->serviceRepository->update($id, $data);
    }

}
