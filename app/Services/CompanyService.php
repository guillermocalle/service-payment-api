<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Exceptions\RenderableException;
use App\Models\CompanyCustomerService as CompanyCustomerServiceModel;
use App\Models\Customer;
use App\Models\PaymentMonth;
use App\Models\PaymentPeriod;
use App\Models\Service;
use App\Repositories\CompanyRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\PaymentMonthRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class CompanyService
{
    protected $companyRepository;

    protected $customerRepository;
    protected $paymentMonthService;
    protected $serviceService;
    protected $companyCustomerService;
    protected $companyCustomerServiceService;
    protected $customerService;
    protected $paymentPeriodService;
    protected $paymentMethodService;
    protected $paymentStateService;
    protected $paymentMonthRepository;
    protected $paymentDateService;
    protected $partialPaymentService;


    public function __construct(CompanyRepository $companyRepository,
                                CustomerRepository            $customerRepository,
                                PaymentMonthService           $paymentMonthService,
                                CompanyCustomerService        $companyCustomerService,
                                CompanyCustomerServiceService $companyCustomerServiceService,
                                ServiceService                $serviceService,
                                CustomerService               $customerService,
                                PaymentPeriodService          $paymentPeriodService,
                                PaymentMethodService          $paymentMethodService,
                                PaymentStateService           $paymentStateService,
                                PaymentMonthRepository        $paymentMonthRepository,
                                PartialPaymentDateService     $paymentDateService,
                                PartialPaymentService         $partialPaymentService
    )
    {
        $this->companyRepository = $companyRepository;
        $this->customerRepository = $customerRepository;
        $this->paymentMonthService = $paymentMonthService;
        $this->companyCustomerService = $companyCustomerService;
        $this->companyCustomerServiceService = $companyCustomerServiceService;
        $this->serviceService = $serviceService;
        $this->customerService = $customerService;
        $this->paymentPeriodService = $paymentPeriodService;
        $this->paymentMethodService = $paymentMethodService;
        $this->paymentStateService = $paymentStateService;
        $this->paymentMonthRepository = $paymentMonthRepository;
        $this->paymentDateService = $paymentDateService;
        $this->partialPaymentService = $partialPaymentService;
    }

    public function getAllCompanies()
    {
        return $this->companyRepository->getAll();
    }

    public function getCompanyById($id)
    {
        return $this->companyRepository->find($id);
    }

    public function createCompany(array $data)
    {
        return $this->companyRepository->create($data);
    }

    public function createCustomer(array $data)
    {
        DB::beginTransaction();
        try {
            $company = $this->companyRepository->find($data['company']['id']);

            $customer = $this->companyRepository->createCustomer($data);

            $companyCustomer = $this->companyCustomerService->getOrCreateCompanyCustomer([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
            ]);

            if (!empty($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $serviceData) {
                    $service = $this->serviceService->getServiceById($serviceData['id']);

                    $this->companyCustomerServiceService->getOrCreateCompanyCustomerService([
                        'company_customer_id' => $companyCustomer->id,
                        'service_id' => $service->id,
                    ]);
                }
            }

            DB::commit();
            return $customer;

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function createPaymentMonthOrPartial(array $data)
    {
        $company = $this->companyRepository->find($data['company']['id']);
        $customer = $this->customerService->findCustomer2($data['customer']['id']);
        $service = $this->serviceService->getServiceById($data['service']['id']);

        $companyCustomer = $this->companyCustomerService->getOrCreateCompanyCustomer([
            'company_id' => $company->id,
            'customer_id' => $customer->id,
        ]);

        $companyCustomerService = $this->companyCustomerServiceService->getOrCreateCompanyCustomerService([
            'company_customer_id' => $companyCustomer->id,
            'service_id' => $service->id,
        ]);

        $period = $this->paymentPeriodService->getOrCreatePaymentPeriod([
            'month' => $data['payment_period']['month'],
            'year' => $data['payment_period']['year'],
        ]);

        $method = $this->paymentMethodService->getPaymentMethodById($data['payment_method']['id']);
        $state = $this->paymentStateService->getPaymentStateById($data['payment_state']['id']);

        $paymentMonth = $companyCustomerService->paymentMonths()
            ->where('payment_period_id', $period->id)
            ->first();

        if (!$paymentMonth) {
            $paymentMonth = $this->companyRepository->createPaymentMonth([
                'amount' => 0,
                'paymentPeriod' => $period,
                'paymentMethod' => $method,
                'paymentState' => $state,
            ]);

            $companyCustomerService->paymentMonths()->attach($paymentMonth->id);
        }

        if (!empty($data['partial_payments'])) {
            foreach ($data['partial_payments'] as $partial) {
                $this->partialPaymentService->createPartialPayment(
                    $partial['partial_amount'],
                    $partial['day'],
                    $partial['month'],
                    $paymentMonth
                );
            }
        } else {
            $paymentMonth->amount = $data['amount'];
            $paymentMonth->payment_state_id = $state->id;
            $paymentMonth->save();
        }

        return $paymentMonth->load('partialPayments');
    }



    public function createAnnualPayment(array $data)
    {
        return DB::transaction(function () use ($data) {
            $company = $this->companyRepository->find($data['company']['id']);
            $customer = $this->customerService->findCustomer2($data['customer']['id']);
            $service = $this->serviceService->getServiceById($data['service']['id']);

            $companyCustomer = $this->companyCustomerService->getOrCreateCompanyCustomer([
                'company_id' => $company->id,
                'customer_id' => $customer->id,
            ]);

            $companyCustomerService = $this->companyCustomerServiceService->getOrCreateCompanyCustomerService([
                'company_customer_id' => $companyCustomer->id,
                'service_id' => $service->id,
            ]);

            $startMonth = $data['payment_period']['month'];
            $year = $data['payment_period']['year'];

            $method = $this->paymentMethodService->getPaymentMethodById($data['payment_method']['id']);
            $state = $this->paymentStateService->getPaymentStateById($data['payment_state']['id']);

            $createdPayments = [];

            for ($i = 0; $i < 12; $i++) {
                $currentMonth = ($startMonth + $i - 1) % 12 + 1;
                $currentYear = $year + intval(($startMonth + $i - 1) / 12);

                $period = PaymentPeriod::where('month', $currentMonth)
                    ->where('year', $currentYear)
                    ->first();

                if ($period) {
                    $exists = $companyCustomerService->paymentMonths()
                        ->where('payment_period_id', $period->id)
                        ->exists();

                    if ($exists) {
                        throw new RenderableException("Payment already exists for {$currentMonth}/{$currentYear}.");
                    }
                }
            }

            for ($i = 0; $i < 12; $i++) {
                $currentMonth = ($startMonth + $i - 1) % 12 + 1;
                $currentYear = $year + intval(($startMonth + $i - 1) / 12);


                $period = $this->paymentPeriodService->getOrCreatePaymentPeriod([
                    'month' => $currentMonth,
                    'year' => $currentYear,
                ]);

                $paymentMonth = $this->companyRepository->createAnnual([
                    'amount' => $data['amount'],
                    'paymentPeriod' => $period,
                    'paymentMethod' => $method,
                    'paymentState' => $state,
                ]);

                $companyCustomerService->paymentMonths()->attach($paymentMonth->id);

                $createdPayments[] = $paymentMonth;
            }

            return $createdPayments;
        });
    }



    public function deletePaymentMonth($companyId, $customerId, $serviceId, $month, $year)
    {
        $period = PaymentPeriod::where('month', $month)
            ->where('year', $year)
            ->first();

        if (!$period) {
            throw new \RuntimeException("No payment period.");
        }

        $companyCustomerService = CompanyCustomerServiceModel::whereHas('companyCustomer', function ($q) use ($companyId, $customerId) {
            $q->where('company_id', $companyId)
                ->where('customer_id', $customerId);
        })
            ->where('service_id', $serviceId)
            ->first();

        if (!$companyCustomerService) {
            throw new \RuntimeException("Service is not associated with this customer and company.");
        }

        $paymentMonth = $companyCustomerService->paymentMonths()
            ->where('payment_period_id', $period->id)
            ->first();

        if (!$paymentMonth) {
            throw new \RuntimeException("Payment month not found for the given customer, service, company, and period.");
        }

        if ($paymentMonth->paymentState->state_name !== 'Paid') {
            throw new \RuntimeException("Invalid paid status.");
        }

        $companyCustomerService->paymentMonths()->detach($paymentMonth->id);

        if ($paymentMonth->companyCustomerServices()->count() === 0) {
            $this->paymentMonthRepository->deletePaymentMonth($paymentMonth);
        }

    }

    public function deleteAnnualPayment(int $companyId, int $customerId, int $serviceId, int $year)
    {
        $companyCustomerService = CompanyCustomerServiceModel::whereHas('companyCustomer', function ($q) use ($companyId, $customerId) {
            $q->where('company_id', $companyId)
                ->where('customer_id', $customerId);
        })
            ->where('service_id', $serviceId)
            ->first();

        if (!$companyCustomerService) {
            throw new \RuntimeException("The service is not assigned to this customer in this company.");
        }

        $paymentMonths = $companyCustomerService->paymentMonths()
            ->whereHas('paymentPeriod', function ($q) use ($year) {
                $q->where('year', $year);
            })
            ->with(['paymentPeriod', 'paymentState'])
            ->get();

        if ($paymentMonths->isEmpty()) {
            throw new \RuntimeException("No monthly payments found for the year $year.");
        }

        $paidMonths = $paymentMonths->filter(function ($pm) {
            return $pm->paymentState->state_name === 'Paid';
        });

        if ($paidMonths->isEmpty()) {
            throw new \RuntimeException("At least one paid month is required to delete the annual payment.");
        }

        $deletedPayments = 0;
        $deletedPeriods = 0;

        foreach ($paidMonths as $paymentMonth) {
            $companyCustomerService->paymentMonths()->detach($paymentMonth->id);

            if ($paymentMonth->companyCustomerServices()->count() === 0) {
                $this->paymentMonthRepository->deleteAnnualPayment($paymentMonth);
                $deletedPayments++;

                $stillUsed = PaymentMonth::where('payment_period_id', $paymentMonth->payment_period_id)->exists();
                if (!$stillUsed) {
                    $paymentMonth->paymentPeriod()->delete();
                    $deletedPeriods++;
                }
            }
        }

        $first = $paidMonths->first();
        $last = $paidMonths->last();

        return [
            'deleted_payments_count' => $deletedPayments,
            'deleted_periods_count' => $deletedPeriods,
            'message' => "Annual payment for year $year successfully deleted",
            'deleted_range' => [
                'from' => $first->paymentPeriod->month . '/' . $first->paymentPeriod->year,
                'to' => $last->paymentPeriod->month . '/' . $last->paymentPeriod->year
            ]
        ];
    }

    public function updatePaymentMonth(array $data)
    {
        return DB::transaction(function () use ($data) {
            $company = $this->companyRepository->find($data['company']['id']);
            $results = [];

            foreach ($data['company']['customers'] as $customerData) {
                $customer = $this->customerService->findCustomer2($customerData['id']);

                $companyCustomer = $this->companyCustomerService->getOrCreateCompanyCustomer([
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                ]);

                foreach ($customerData['services'] as $serviceData) {
                    $service = $this->serviceService->getServiceById($serviceData['id']);

                    $companyCustomerService = $this->companyCustomerServiceService->getOrCreateCompanyCustomerService([
                        'company_customer_id' => $companyCustomer->id,
                        'service_id' => $service->id,
                    ]);

                    $period = $this->paymentPeriodService->getOrCreatePaymentPeriod([
                        'month' => $serviceData['payment']['payment_period']['month'],
                        'year' => $serviceData['payment']['payment_period']['year'],
                    ]);

                    $method = $this->paymentMethodService->getPaymentMethodById($serviceData['payment']['payment_method']['id']);
                    $state = $this->paymentStateService->getPaymentStateById($serviceData['payment']['payment_state']['id']);

                    if (isset($serviceData['payment']['id'])) {
                        $paymentMonth = $companyCustomerService->paymentMonths()
                            ->where('payment_months.id', $serviceData['payment']['id'])
                            ->firstOrFail();

                        $paymentMonth = $this->companyRepository->updatePaymentMonth($paymentMonth, [
                            'amount' => $serviceData['payment']['amount'],
                            'payment_period_id' => $period->id,
                            'payment_method' => $serviceData['payment']['payment_method'],
                            'payment_state' => $serviceData['payment']['payment_state'],
                        ]);
                    } else {

                        $paymentMonth = $this->companyRepository->createPaymentMonth([
                            'amount' => $serviceData['payment']['amount'],
                            'paymentPeriod' => $period,
                            'paymentMethod' => $method,
                            'paymentState' => $state,

                        ]);

                        $companyCustomerService->paymentMonths()->attach($paymentMonth->id);

                        $paymentMonth->load('companyCustomerServices');

                    }

                    $results[] = $paymentMonth;
                }
            }

            return $results;
        });
    }

    public function updateCompany($id, array $data)
    {
        $company = $this->companyRepository->find($id);

        if (isset($data['customers']) && is_array($data['customers']) ) {

            $customerNames = array_map(
                fn($c) => strtolower(trim($c['full_name'] ?? '')),
                $data['customers']
            );

            $duplicates = array_diff_assoc($customerNames, array_unique($customerNames));

            if (!empty($duplicates)) {
                throw new \RuntimeException('Duplicate customer.');
            }

            foreach ($data['customers'] as $customerData) {
                if (isset($customerData['id'])) {
                    $customer = $this->customerService->findCustomer2($customerData['id']);

                    if (!$customer) {
                        throw new \RuntimeException('Customer not found for id: ' . $customerData['id']);
                    }

                    $company->customers()->syncWithoutDetaching([$customer->id]);
                }
            }
        }

        return $this->companyRepository->update($id, $data);
    }

    public function deleteCustomer(int $companyId, int $customerId)
    {
        return DB::transaction(function () use ($companyId, $customerId) {
            $company = $this->companyRepository->find($companyId);
            if (!$company) {
                throw new \RuntimeException('Company not found');
            }

            $customer = $this->customerRepository->findCustomer2($customerId);
            if (!$customer) {
                throw new \RuntimeException('Customer not found');
            }

            $companyCustomer = $this->companyRepository->findCompanyCustomer($companyId, $customerId);
            if (!$companyCustomer) {
                throw new \RuntimeException("Customer is not associated with this company.");
            }

            foreach ($companyCustomer->services as $companyCustomerService) {
                $paymentMonths = $this->companyRepository->detachPaymentMonths($companyCustomerService);

                foreach ($paymentMonths as $paymentMonth) {
                    if ($paymentMonth->companyCustomerServices()->count() === 0) {
                        $paymentMonth->delete();
                    }
                }

                $this->companyRepository->deleteCompanyCustomerService($companyCustomerService);
            }

            $this->companyRepository->deleteCompanyCustomer($companyCustomer);

            if ($customer->companies()->count() === 0) {
                $customer->delete();
            }

            return $company;
        });
    }

    public function newCustomer(array $data)
    {
        return DB::transaction(function () use ($data) {
            $companyData = $data['company'];
            $company = $this->companyRepository->find($companyData['id']);

            if (isset($companyData['customers']) && is_array($companyData['customers'])) {
                $customerNames = array_map(
                    fn($c) => strtolower(trim($c['full_name'] ?? '')),
                    $companyData['customers']
                );

                $duplicates = array_diff_assoc($customerNames, array_unique($customerNames));

                if (!empty($duplicates)) {
                    throw new \RuntimeException('Duplicate customer names are not allowed.');
                }
            }

            $results = [];

            foreach ($companyData['customers'] as $customerData) {

                $customer = $this->companyRepository->createCustomer($customerData);

                $companyCustomer = $this->companyCustomerService->getOrCreateCompanyCustomer([
                    'company_id' => $company->id,
                    'customer_id' => $customer->id,
                ]);

                foreach ($customerData['services'] as $serviceData) {
                    $service = $this->serviceService->getServiceById($serviceData['id']);

                    $companyCustomerService = $this->companyCustomerServiceService->getOrCreateCompanyCustomerService([
                        'company_customer_id' => $companyCustomer->id,
                        'service_id' => $service->id,
                    ]);

                    $period = $this->paymentPeriodService->getOrCreatePaymentPeriod([
                        'month' => $serviceData['payment']['payment_period']['month'],
                        'year' => $serviceData['payment']['payment_period']['year'],
                    ]);

                    $method = $this->paymentMethodService->getPaymentMethodById($serviceData['payment']['payment_method']['id']);
                    $state = $this->paymentStateService->getPaymentStateById($serviceData['payment']['payment_state']['id']);

                    $paymentMonth = $this->companyRepository->createPaymentMonth([
                        'amount' => $serviceData['payment']['amount'],
                        'paymentPeriod' => $period,
                        'paymentMethod' => $method,
                        'paymentState' => $state,
                    ]);

                    $companyCustomerService->paymentMonths()->attach($paymentMonth->id);

                    $results[] = [
                        'customer' => $customer,
                        'service' => $service,
                        'payment_month' => $paymentMonth,
                    ];
                }
            }

            return $results;
        });
    }


    public function generatePaymentReceipt(int $companyId, int $customerId, int $serviceId, int $month, int $year)
    {
        try {
            $paymentMonth = $this->companyRepository->getPaymentReceipt(
                $companyId, $customerId, $serviceId, $month, $year
            );
        } catch (ModelNotFoundException $e) {
            abort(404, "There is no monthly payment.");
        }

        $relation = $paymentMonth->companyCustomerServices->firstWhere(function ($rel) use ($companyId, $customerId, $serviceId) {
            return $rel->companyCustomer->company_id == $companyId &&
                $rel->companyCustomer->customer_id == $customerId &&
                $rel->service_id == $serviceId;
        });

        if (!$relation) {
            throw new \RuntimeException("No matching company-customer-service relation found.");
        }

        $customer = $relation->companyCustomer->customer;
        $company = $relation->companyCustomer->company;
        $service = $relation->service;

        $data = [
            'paymentMonth' => $paymentMonth,
            'customer' => $customer,
            'service' => $service,
            'company' => $company,
        ];

        $customPaper = [0, 0, 226.77, 190.00];

        return Pdf::loadView('pdfs.payment_receipt', $data)
            ->setPaper($customPaper, 'portrait')
            ->download("payment_receipt_{$customerId}_{$month}-{$year}.pdf");
    }


    public function generatePaymentReceiptImage(int $companyId, int $customerId, int $serviceId, int $month, int $year)
    {
        try {
            $paymentMonth = $this->companyRepository->getPaymentReceiptImage(
                $companyId, $customerId, $serviceId, $month, $year
            );
        } catch (ModelNotFoundException $e) {
            abort(404, "There is no monthly payment.");
        }

        $relation = $paymentMonth->companyCustomerServices->firstWhere(function ($rel) use ($companyId, $customerId, $serviceId) {
            return $rel->companyCustomer->company_id == $companyId &&
                $rel->companyCustomer->customer_id == $customerId &&
                $rel->service_id == $serviceId;
        });

        if (!$relation) {
            throw new \RuntimeException("No matching company-customer-service relation found.");
        }

        $customer = $relation->companyCustomer->customer;
        $company = $relation->companyCustomer->company;
        $service = $relation->service;

        $data = [
            'paymentMonth' => $paymentMonth,
            'customer' => $customer,
            'service' => $service,
            'company' => $company,
        ];

        $customSize = [0, 0, 226.77, 190.00];

        $widthPx  = (int) round(($customSize[2] - $customSize[0]) * 1.33);
        $heightPx = (int) round(($customSize[3] - $customSize[1]) * 1.33);

        $imageContent = Browsershot::html(view('pdfs.payment_receipt', $data)->render())
            ->windowSize($widthPx, $heightPx)
            ->clip(0, 0, $widthPx, $heightPx)
            ->format('jpeg')
            ->screenshot();

        $filename = "payment_receipt_customer_{$customerId}_{$month}-{$year}.jpeg";

        return response($imageContent)
            ->header('Content-Type', 'image/jpeg')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"");
    }

    public function generateAnnualPaymentReceipt(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear)
    {
        if ($startMonth < 1 || $startMonth > 12 || $endMonth < 1 || $endMonth > 12) {
            throw new \RuntimeException("Invalid month. It does not match the valid months for an annual payment.");
        }

        $startDate = Carbon::create($startYear, $startMonth, 1);
        $endDate = Carbon::create($endYear, $endMonth, 1);

        if ($startDate->gt($endDate)) {
            throw new \RuntimeException("Start date cannot be after end date.");
        }

        $totalMonthsInRange = ($endYear - $startYear) * 12 + ($endMonth - $startMonth) + 1;
        if ($totalMonthsInRange < 1 || $totalMonthsInRange > 13) {
            throw new \RuntimeException("Annual payment range must be between 1 and 12 months.");
        }

        $paymentMonths = $this->companyRepository->getAnnualPaymentReceipt($companyId, $customerId, $serviceId, $startMonth, $startYear, $endMonth, $endYear);

        if ($paymentMonths->isEmpty()) {
            throw new NotFoundException("No annual payment found for the range $startMonth/$startYear to $endMonth/$endYear. Please check that this corresponds to an existing annual payment period.");
        }

        $monthsCount = $paymentMonths->count();

        if ($monthsCount < 1) {
            throw new \RuntimeException("Annual payment must have at least 1 month. Found: $monthsCount months.");
        }

        $firstPayment = $paymentMonths->first();

        $relation = $firstPayment->companyCustomerServices->first();

        if (!$relation) {
            throw new \RuntimeException("No CompanyCustomerService relation found.");
        }

        $customer = $relation->companyCustomer->customer;
        $company = $relation->companyCustomer->company;
        $service = $relation->service;

        if (!$customer || !$company || !$service) {
            throw new \RuntimeException("Missing associated data.");
        }

        $monthlyAmount = $firstPayment->amount;
        $totalAmount = $paymentMonths->sum('amount');

        $startDate = $paymentMonths->first()->paymentPeriod;
        $endDate = $paymentMonths->last()->paymentPeriod;

        $data = [
            'customer' => $customer,
            'company' => $company,
            'service' => $service,
            'paymentMonths' => $paymentMonths,
            'monthlyAmount' => $monthlyAmount,
            'monthsCount' => $monthsCount,
            'totalAmount' => $totalAmount,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];

        $customPaper = [0, 0, 226.77, 190.00];

        return Pdf::loadView('pdfs.annual_payment_receipt', $data)
            ->setPaper($customPaper, 'portrait')
            ->download("annual_receipt_customer_{$customerId}_{$startDate->month}-{$startDate->year}_to_{$endDate->month}-{$endDate->year}.pdf");
    }


    public function generateAnnualPaymentReceiptImage(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear)
    {
        if ($startMonth < 1 || $startMonth > 12 || $endMonth < 1 || $endMonth > 12) {
            throw new \RuntimeException("Invalid month. It does not match the valid months for an annual payment.");
        }

        $startDate = $startYear * 100 + $startMonth;
        $endDate   = $endYear * 100 + $endMonth;

        if ($startDate > $endDate) {
            throw new \RuntimeException("The start date cannot be later than the end date.");
        }

        $paymentMonths = $this->companyRepository->getAnnualPaymentReceiptImage($companyId, $customerId, $serviceId, $startMonth, $startYear, $endMonth, $endYear);

        if ($paymentMonths->isEmpty()) {
            throw new NotFoundException("No annual payment found for the range $startMonth/$startYear to $endMonth/$endYear.");
        }

        $monthsCount = $paymentMonths->count();
        if ($monthsCount > 12) {
            throw new \RuntimeException("The selected range exceeds the maximum of 12 months for an annual payment.");
        }

        $firstPayment = $paymentMonths->first();

        $relation = $firstPayment->companyCustomerServices->first();

        if (!$relation) {
            throw new \RuntimeException("No CompanyCustomerService relation found.");
        }

        $customer = $relation->companyCustomer->customer;
        $company = $relation->companyCustomer->company;
        $service = $relation->service;

        if (!$customer || !$company || !$service) {
            throw new \RuntimeException("Missing associated data.");
        }

        $monthlyAmount = $firstPayment->amount;
        $monthsCount = $paymentMonths->count();
        $totalAmount = $paymentMonths->sum('amount');

        $startDate = $paymentMonths->first()->paymentPeriod;
        $endDate = $paymentMonths->last()->paymentPeriod;

        $data = [
            'customer' => $customer,
            'company' => $company,
            'service' => $service,
            'paymentMonths' => $paymentMonths,
            'monthlyAmount' => $monthlyAmount,
            'monthsCount' => $monthsCount,
            'totalAmount' => $totalAmount,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml(view('pdfs.annual_payment_receipt', $data)->render());

        $customPaper = [0, 0, 226.77, 190.00]; // tamaño en pt
        $dompdf->setPaper($customPaper);
        $dompdf->render();

        $pdfContent = $dompdf->output();

        $imagick = new \Imagick();

        $imagick->setResolution(96, 96);
        $imagick->readImageBlob($pdfContent . '[0]');
        $imagick->setImageUnits(\Imagick::RESOLUTION_PIXELSPERINCH);

        $imagick->setImageBackgroundColor('white');
        $imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);

        $imagick->setImageFormat('jpeg');
        $imagick->setImageCompressionQuality(90);

        $imageContent = $imagick->getImageBlob();
        $imagick->clear();
        $imagick->destroy();

        $filename = "annual_receipt_customer_{$customerId}_{$startDate->month}-{$startDate->year}_to_{$endDate->month}-{$endDate->year}.jpeg";

        return response($imageContent)
            ->header('Content-Type', 'image/jpeg')
            ->header('Content-Disposition', "attachment; filename=\"$filename\"");


    }


}
