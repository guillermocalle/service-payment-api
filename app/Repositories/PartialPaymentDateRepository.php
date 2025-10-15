<?php

namespace App\Repositories;

use App\Models\PartialPaymentDate;
use App\Models\PaymentDate;

class PartialPaymentDateRepository
{
    public function create(array $data): PartialPaymentDate
    {
        return PartialPaymentDate::create([
            'day' => $data['day'],
            'month' => $data['month'],
        ]);
    }

    public function find(int $id): ?PartialPaymentDate
    {
        return PartialPaymentDate::find($id);
    }

    public function at(int $day, int $month): PartialPaymentDate
    {
        /*$paymentDate = PartialPaymentDate::where('day', $day)->where('month', $month)->first();

        if (!$paymentDate) {
            $paymentDate = $this->create(['day' => $day, 'month' => $month]);
        }

        return $paymentDate;*/
        return PartialPaymentDate::firstOrCreate(['day' => $day, 'month' => $month]);

    }

}
