<?php

namespace App\Services;

use App\Models\PaymentPeriod;
use App\Repositories\PaymentPeriodRepository;

class PaymentPeriodService
{
    protected $paymentPeriodRepository;

    public function __construct(PaymentPeriodRepository $paymentPeriodRepository)
    {
        $this->paymentPeriodRepository = $paymentPeriodRepository;
    }

    public function getAllPaymentPeriods()
    {
        return $this->paymentPeriodRepository->getAll();
    }

    public function getPaymentPeriodById($id)
    {
        return $this->paymentPeriodRepository->find($id);
    }

    public function createPaymentPeriod(array $data)
    {
        return $this->paymentPeriodRepository->create($data);
    }

    public function updatePaymentPeriod($id, array $data)
    {
        return $this->paymentPeriodRepository->update($id, $data);
    }

    public function getOrCreatePaymentPeriod(array $attributes)
    {
        return $this->paymentPeriodRepository->getOrCreatePaymentPeriod($attributes);
    }

}
