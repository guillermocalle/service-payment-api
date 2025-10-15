<?php

namespace App\Repositories;

use App\Models\PartialPayment;
use App\Models\PaymentMonth;

class PartialPaymentRepository
{
    public function create(array $data): PartialPayment
    {
        return PartialPayment::create([
            'partial_payment_date_id' => $data['partial_payment_date_id'],
            'partial_amount' => $data['partial_amount'],
        ]);
    }

    public function attachToPaymentMonth(PartialPayment $partialPayment, PaymentMonth $paymentMonth)
    {
        $paymentMonth->partialPayments()->attach($partialPayment->id);
    }

    public function getByPaymentMonth(PaymentMonth $paymentMonth)
    {
        return $paymentMonth->partialPayments()->get();
    }

}
