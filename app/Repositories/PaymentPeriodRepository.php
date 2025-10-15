<?php

namespace App\Repositories;

use App\Models\PaymentPeriod;

class PaymentPeriodRepository
{
    public function getAll()
    {
        $paymentPeriod = new PaymentPeriod();
        return $paymentPeriod->getAllPaymentPeriods();
    }

    public function find(int $id)
    {
        $paymentPeriod = new PaymentPeriod();
        return $paymentPeriod->getPaymentPeriodById($id);
    }

    public function create(array $data)
    {
        $paymentPeriod = new PaymentPeriod();
        return $paymentPeriod->createPaymentPeriod($data['month'], $data['year']);
    }

    public function update(int $id, array $data)
    {
        $paymentPeriod = (new PaymentPeriod())->getPaymentPeriodById($id);
        $paymentPeriod->updatePaymentPeriod($data['month'], $data['year']);
        return $paymentPeriod;
    }

    public function getOrCreatePaymentPeriod(array $attributes)
    {
        return PaymentPeriod::firstOrCreate($attributes);
    }

}
