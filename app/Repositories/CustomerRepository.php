<?php

namespace App\Repositories;

use App\Models\Customer;

class CustomerRepository
{
    protected Customer $model;

    public function __construct(Customer $model)
    {
        $this->model = $model;
    }

    public function getAll()
    {
        return Customer::with([
            'companyCustomers.company',
            'companyCustomers.services.service.coin'
        ])->get();
    }

    public function find($id)
    {
        return Customer::with([
            'companyCustomers.company',
            'companyCustomers.services.service.coin'
        ])->findOrFail($id);
    }

    public function findCustomer2($id)
    {
        return $this->model->getCustomerById($id);
    }

    public function update($id, array $data)
    {
        $customer = $this->find($id);
        $updateCustomer = Customer::at($data['full_name'], $data['phone'], $data['monthly_due_date']);
        $customer->update($updateCustomer->convertArray());
        return $customer;
    }

}
