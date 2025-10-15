<?php

namespace App\Repositories;

use App\Models\CompanyCustomerService;

class CompanyCustomerServiceRepository
{
    public function getOrCreateCompanyCustomerService(array $attributes)
    {
        return CompanyCustomerService::firstOrCreate($attributes);
    }
}
