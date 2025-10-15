<?php

namespace App\Repositories;

use App\Models\CompanyCustomer;

class CompanyCustomerRepository
{
    public function getOrCreateCompanyCustomer(array $attributes)
    {
        return CompanyCustomer::firstOrCreate($attributes);
    }
}
