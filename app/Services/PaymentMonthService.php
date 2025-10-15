<?php

namespace App\Services;

use App\Repositories\PaymentMonthRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\ModelNotFoundException;
class PaymentMonthService
{
    private $paymentMonthRepository;

    public function __construct(PaymentMonthRepository $paymentMonthRepository)
    {
        $this->paymentMonthRepository = $paymentMonthRepository;
    }

    public function getAllPaymentMonths()
    {
        return $this->paymentMonthRepository->getAll();
    }

    public function getPaymentMonthById(int $id)
    {
        return $this->paymentMonthRepository->find($id);
    }

}
