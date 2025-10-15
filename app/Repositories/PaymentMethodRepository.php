<?php

namespace App\Repositories;

use App\Models\PaymentMethod;

class PaymentMethodRepository
{
    public function getAll()
    {
        $paymentMethods = new PaymentMethod();
        return $paymentMethods->getAllPaymentMethods();
    }

    public function find($id)
    {
        $paymentMethod = new PaymentMethod();
        return $paymentMethod->getPaymentMethodById($id);
    }

    public function create(array $data)
    {
        $paymentMethod = new PaymentMethod();
        return $paymentMethod->createPaymentMethod($data['method_name']);
    }

    public function update($id, array $data)
    {
        $paymentMethod = (new PaymentMethod())->getPaymentMethodById($id);
        return $paymentMethod->updatePaymentMethod($data['method_name']);
    }

}
