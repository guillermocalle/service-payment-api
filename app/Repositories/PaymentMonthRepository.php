<?php

namespace App\Repositories;

use App\Models\PaymentMonth;

class PaymentMonthRepository
{
    public function __construct(PaymentMonth $model)
    {
        $this->model = $model;
    }

    public function getAll()
    {
        return $this->model->getAllPaymentMonths();
    }

    public function find($id)
    {
        return $this->model->getPaymentMonthById($id);
    }

    public function createPaymentMonth(array $data)
    {
        return (new PaymentMonth)->createPaymentMonth(
            $data['amount'],
            $data['paymentPeriod'],
            $data['paymentMethod'],
            $data['paymentState']
        );

    }

    public function deletePaymentMonth(PaymentMonth $paymentMonth)
    {
        return $paymentMonth->deletePaymentMonth();
    }

    public function deleteAnnualPayment(PaymentMonth $paymentMonth)
    {
        return $paymentMonth->deleteAnnualPayment();
    }

}
