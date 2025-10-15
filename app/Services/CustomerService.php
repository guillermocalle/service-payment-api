<?php

namespace App\Services;

use App\Models\Service;
use App\Repositories\CustomerRepository;

class CustomerService
{
    protected $customerRepository;
    protected $serviceService;

    protected CompanyCustomerService $companyCustomerService;
    protected CompanyCustomerServiceService $companyCustomerServiceService;

    public function __construct(CustomerRepository $customerRepository, ServiceService $serviceService,
                                CompanyCustomerService $companyCustomerService,
                                CompanyCustomerServiceService $companyCustomerServiceService,

    )
    {
        $this->customerRepository = $customerRepository;
        $this->serviceService = $serviceService;
        $this->companyCustomerService = $companyCustomerService;
        $this->companyCustomerServiceService = $companyCustomerServiceService;
    }

    public function getAllCustomers()
    {
        return $this->customerRepository->getAll();
    }

    public function getCustomerById($id)
    {
        return $this->customerRepository->find($id);
    }

    public function findCustomer2($id)
    {
        return $this->customerRepository->findCustomer2($id);
    }

    public function updateCustomer($id, array $data)
    {
        $customer = $this->customerRepository->find($id);

        if (isset($data['services']) && is_array($data['services'])) {
            foreach ($data['services'] as $serviceData) {
                if (isset($serviceData['id'])) {
                    $service = Service::find($serviceData['id']);

                    if(!$service) {
                        throw new \RuntimeException('Service not found for ID: ' . $serviceData['id']);
                    }

                    $customer->services()->syncWithoutDetaching([$service->id]);
                }
            }
        }

        $customer->update($data);
        return $customer;
    }

}
