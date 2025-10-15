<?php

namespace App\Services;

use App\Models\PartialPayment;
use App\Models\PaymentMonth;
use App\Models\PaymentState;
use App\Repositories\PartialPaymentRepository;

class PartialPaymentService
{
    protected $repo;
    protected $partialPaymentDateService;

    public function __construct(
        PartialPaymentRepository $repo,
        PartialPaymentDateService $partialPaymentDateService
    )
    {
        $this->repo = $repo;
        $this->partialPaymentDateService = $partialPaymentDateService;
    }

    public function createPartialPayment(float $amount, int $day, int $month, PaymentMonth $paymentMonth): PartialPayment
    {
        $paymentDate = $this->partialPaymentDateService->getOrCreate($day, $month);

        $partialPayment = $this->repo->create([
            'partial_payment_date_id' => $paymentDate->id,
            'partial_amount' => $amount,
        ]);

        $this->repo->attachToPaymentMonth($partialPayment, $paymentMonth);

        $companyCustomerService = $paymentMonth->companyCustomerServices()->first();
        if (!$companyCustomerService) {
            throw new \Exception("No CompanyCustomerService was found for this PaymentMonth.");
        }

        $service = $companyCustomerService->service;

        $totalPaid = $paymentMonth->partialPayments()->sum('partial_amount');
        $paymentMonth->amount = $totalPaid;

        if ($totalPaid >= $service->price) {
            $paidState = PaymentState::where('state_name', 'Paid')->first();
            $paymentMonth->payment_state_id = $paidState->id;
        } else {
            $partialState = PaymentState::where('state_name', 'Partial')->first();
            $paymentMonth->payment_state_id = $partialState->id;
        }

        $paymentMonth->save();

        return $partialPayment;
    }


    public function getByPaymentMonth(PaymentMonth $paymentMonth)
    {
        return $this->repo->getByPaymentMonth($paymentMonth->id);
    }

}
