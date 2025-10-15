<?php

namespace App\Services;

use App\Repositories\PaymentMethodRepository;

class PaymentMethodService
{
    protected $paymentMethodRepository;

    public function __construct(PaymentMethodRepository $paymentMethodRepository)
    {
        $this->paymentMethodRepository = $paymentMethodRepository;
    }

    public function getAllPaymentMethods()
    {
        return $this->paymentMethodRepository->getAll();
    }

    public function getPaymentMethodById($id)
    {
        return $this->paymentMethodRepository->find($id);
    }

    public function createPaymentMethod(array $data)
    {
        return $this->paymentMethodRepository->create($data);
    }

    public function updatePaymentMethod($id, array $data)
    {
        return $this->paymentMethodRepository->update($id, $data);
    }

}
