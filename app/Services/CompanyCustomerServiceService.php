<?php

namespace App\Services;

use App\Models\CompanyCustomer;
use App\Repositories\CompanyCustomerServiceRepository;

class CompanyCustomerServiceService
{
    protected CompanyCustomerServiceRepository $companyCustomerServiceRepository;

    public function __construct(CompanyCustomerServiceRepository $companyCustomerServiceRepository)
    {
        $this->companyCustomerServiceRepository = $companyCustomerServiceRepository;
    }

    public function getOrCreateCompanyCustomerService(array $attributes)
    {
        return $this->companyCustomerServiceRepository->getOrCreateCompanyCustomerService($attributes);
    }

}
