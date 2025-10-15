<?php

namespace App\Services;

use App\Repositories\CompanyCustomerRepository;

class CompanyCustomerService
{
    protected CompanyCustomerRepository $companyCustomerRepository;

    public function __construct(CompanyCustomerRepository $companyCustomerRepository)
    {
        $this->companyCustomerRepository = $companyCustomerRepository;
    }

    public function getOrCreateCompanyCustomer(array $attributes)
    {
        return $this->companyCustomerRepository->getOrCreateCompanyCustomer($attributes);
    }
}
