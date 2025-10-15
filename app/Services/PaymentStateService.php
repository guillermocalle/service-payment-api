<?php

namespace App\Services;

use App\Repositories\PaymentStateRepository;

class PaymentStateService
{
    protected $paymentStateRepository;

    public function __construct(PaymentStateRepository $paymentStateRepository)
    {
        $this->paymentStateRepository = $paymentStateRepository;
    }

    public function getAllPaymentStates()
    {
        return $this->paymentStateRepository->getAll();
    }

    public function getPaymentStateById($id)
    {
        return $this->paymentStateRepository->find($id);
    }

    public function createPaymentState(array $data)
    {
        return $this->paymentStateRepository->create($data);
    }

    public function updatePaymentState($id, array $data)
    {
        return $this->paymentStateRepository->update($id, $data);
    }

}
