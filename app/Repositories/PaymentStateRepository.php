<?php

namespace App\Repositories;

use App\Models\PaymentState;

class PaymentStateRepository
{
    protected PaymentState $model;

    public function __construct(PaymentState $model)
    {
        $this->model = $model;
    }

    public function getAll()
    {
        $paymentStates = new PaymentState();
        return $paymentStates->getAllPaymentStates();
    }

    public function find($id)
    {
        $paymentState = new PaymentState();
        return $paymentState->getPaymentStateById($id);
    }

    public function create(array $data)
    {
        $paymentState = new PaymentState();
        return $paymentState->createPaymentState($data['state_name']);
    }

    public function update($id, array $data)
    {
        $paymentState = $this->find($id);
        return $paymentState->updatePaymentState($data['state_name']);
    }

}
