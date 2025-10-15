<?php

namespace App\Services;

use App\Models\PartialPaymentDate;
use App\Models\PaymentDate;
use App\Repositories\PartialPaymentDateRepository;

class PartialPaymentDateService
{
    protected $repo;

    public function __construct(PartialPaymentDateRepository $repo)
    {
        $this->repo = $repo;
    }

    public function getOrCreate(int $day, int $month): PartialPaymentDate
    {
        return $this->repo->at($day, $month);
    }

}
