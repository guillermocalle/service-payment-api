<?php

namespace App\Repositories;

use App\Models\Company;
use App\Models\CompanyCustomer;
use App\Models\CompanyCustomerService;
use App\Models\Customer;
use App\Models\PaymentMonth;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CompanyRepository
{
    protected Company $model;

    public function __construct(Company $model)
    {
        $this->model = $model;
    }

    public function getAll()
    {
        return Company::with('customers')->get();
    }

    public function find(int $id)
    {
        return $this->model->getCompanyById($id);
    }

    public function createCustomer(array $data)
    {
        $customer = (new Customer)->createCustomer(
            $data['full_name'],
            $data['phone'],
            $data['monthly_due_date']
        );

        return $customer;
    }

    public function createPaymentMonth(array $data)
    {
        $paymentMonth = (new PaymentMonth)->createPaymentMonth(
            $data['amount'],
            $data['paymentPeriod'],
            $data['paymentMethod'],
            $data['paymentState']
        );

        return $paymentMonth;
    }

    public function createAnnual(array $data)
    {
        $paymentMonth = (new PaymentMonth)->createPaymentMonth(
            $data['amount'],
            $data['paymentPeriod'],
            $data['paymentMethod'],
            $data['paymentState']
        );

        if (isset($data['service']['id'])) {
            $paymentMonth->services()->attach($data['service']['id']);
        }

        return $paymentMonth;
    }

    public function updatePaymentMonth(PaymentMonth $paymentMonth, array $data)
    {
        return $paymentMonth->updatePaymentMonth($data);
    }

    public function create(array $data)
    {
        return $this->model->createCompany($data['name'], $data['phone'], $data['address']);
    }

    public function update($id, array $data)
    {
        $company = $this->model->getCompanyById($id);

        return $company->updateCompany(
            $data['name'],
            $data['phone'],
            $data['address'],
        );
    }

    public function findCompanyCustomer(int $companyId, int $customerId)
    {
        return CompanyCustomer::where('company_id', $companyId)
            ->where('customer_id', $customerId)
            ->first();
    }

    public function deleteCompanyCustomer(CompanyCustomer $companyCustomer)
    {
        $companyCustomer->delete();
    }

    public function deleteCompanyCustomerService(CompanyCustomerService $companyCustomerService)
    {
        $companyCustomerService->delete();
    }

    public function detachPaymentMonths(CompanyCustomerService $companyCustomerService)
    {
        $paymentMonths = $companyCustomerService->paymentMonths()->get();
        $companyCustomerService->paymentMonths()->detach();
        return $paymentMonths->all();
    }

    public function getPaymentReceipt(int $companyId, int $customerId, int $serviceId, int $month, int $year): PaymentMonth
    {
        return PaymentMonth::whereHas('companyCustomerServices', function ($q) use ($companyId, $customerId, $serviceId) {
            $q->whereHas('companyCustomer', function ($subQ) use ($companyId, $customerId) {
                $subQ->where('company_id', $companyId)
                    ->where('customer_id', $customerId);
            })->where('service_id', $serviceId);
        })
            ->whereHas('paymentPeriod', function ($q) use ($month, $year) {
                $q->where('month', $month)
                    ->where('year', $year);
            })
            ->with([
                'paymentPeriod',
                'paymentMethod',
                'paymentState',
                'companyCustomerServices.companyCustomer.company',
                'companyCustomerServices.companyCustomer.customer',
                'companyCustomerServices.service.coin',
            ])
            ->firstOrFail();
    }

    public function getPaymentReceiptImage(int $companyId, int $customerId, int $serviceId, int $month, int $year): PaymentMonth
    {
        return PaymentMonth::whereHas('companyCustomerServices', function ($q) use ($companyId, $customerId, $serviceId) {
            $q->whereHas('companyCustomer', function ($subQ) use ($companyId, $customerId) {
                $subQ->where('company_id', $companyId)
                    ->where('customer_id', $customerId);
            })->where('service_id', $serviceId);
        })
            ->whereHas('paymentPeriod', function ($q) use ($month, $year) {
                $q->where('month', $month)
                    ->where('year', $year);
            })
            ->with([
                'paymentPeriod',
                'paymentMethod',
                'paymentState',
                'companyCustomerServices.companyCustomer.company',
                'companyCustomerServices.companyCustomer.customer',
                'companyCustomerServices.service.coin',
            ])
            ->firstOrFail();
    }


    public function getAnnualPaymentReceipt(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear) {
        $requestedStart = Carbon::create((int)$startYear, (int)$startMonth, 1);
        $requestedEnd   = Carbon::create((int)$endYear, (int)$endMonth, 1)->endOfMonth();

        $existingPeriods = $this->getExistingAnnualPeriods($companyId, $customerId, $serviceId);

        $matchingPeriod = null;
        foreach ($existingPeriods as $period) {
            $periodStart = $period['start'];
            $periodEnd = $period['end'];

            if ($periodStart->eq($requestedStart) && $periodEnd->eq($requestedEnd)) {
                $matchingPeriod = $period;
                break;
            }

            $startDiff = abs($periodStart->diffInDays($requestedStart));
            $endDiff = abs($periodEnd->diffInDays($requestedEnd));

            if ($startDiff <= 15 && $endDiff <= 15) {
                $matchingPeriod = $period;
                break;
            }
        }

        if (!$matchingPeriod) {
            return collect();
        }

        $matchingPayments = $matchingPeriod['payments']->filter(function ($payment) use ($requestedStart, $requestedEnd) {
            $paymentDate = Carbon::create((int)$payment->paymentPeriod->year, (int)$payment->paymentPeriod->month, 1);
            return $paymentDate->between($requestedStart, $requestedEnd);
        });

        if ($matchingPayments->isEmpty()) {
            return collect();
        }

        $firstPayment = $matchingPayments->first();
        $sameAmount = $matchingPayments->every(function ($payment) use ($firstPayment) {
            return $payment->amount === $firstPayment->amount &&
                $payment->payment_method_id === $firstPayment->payment_method_id &&
                $payment->payment_state_id === $firstPayment->payment_state_id;
        });

        if (!$sameAmount) {
            return collect();
        }

        return $matchingPayments;
    }

    public function getExistingAnnualPeriods(int $companyId, int $customerId, int $serviceId)
    {
        return PaymentMonth::with('paymentPeriod')
            ->whereHas('companyCustomerServices', function ($q) use ($companyId, $customerId, $serviceId) {
                $q->where('service_id', $serviceId)
                    ->whereHas('companyCustomer', function ($q2) use ($companyId, $customerId) {
                        $q2->where('company_id', $companyId)
                            ->where('customer_id', $customerId);
                    });
            })
            ->get()
            ->groupBy(function($payment) {
                $month = (int)$payment->paymentPeriod->month;
                $year = (int)$payment->paymentPeriod->year;

                $fiscalYear = $month >= 7 ? $year : $year - 1;
                return $fiscalYear;
            })
            ->map(function($group) {
                $payments = $group->sortBy(function($p) {
                    return (int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month;
                });

                $first = $payments->first();
                $last = $payments->last();

                return [
                    'start' => Carbon::create((int)$first->paymentPeriod->year, (int)$first->paymentPeriod->month, 1),
                    'end' => Carbon::create((int)$last->paymentPeriod->year, (int)$last->paymentPeriod->month, 1)->endOfMonth(),
                    'payments' => $payments
                ];
            });
    }



    public function getAnnualPaymentReceiptImage(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear) {
        $requestedStart = Carbon::create((int)$startYear, (int)$startMonth, 1);
        $requestedEnd   = Carbon::create((int)$endYear, (int)$endMonth, 1);

        $startKey = $requestedStart->year * 100 + $requestedStart->month;
        $endKey   = $requestedEnd->year * 100 + $requestedEnd->month;

        if ($endKey === $startKey + 100) {
            return collect();
        }

        $allPayments = PaymentMonth::with([
            'companyCustomerServices.companyCustomer.company',
            'companyCustomerServices.companyCustomer.customer',
            'companyCustomerServices.service.coin',
            'paymentPeriod',
        ])
            ->whereHas('companyCustomerServices', function ($q) use ($companyId, $customerId, $serviceId) {
                $q->where('service_id', $serviceId)
                    ->whereHas('companyCustomer', function ($q2) use ($companyId, $customerId) {
                        $q2->where('company_id', $companyId)
                            ->where('customer_id', $customerId);
                    });
            })
            ->get()
            ->sortBy(fn($p) => ((int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month))
            ->values();

        if ($allPayments->isEmpty()) {
            return collect();
        }

        $groupedPayments = $allPayments->groupBy(fn($payment) =>
            (string)$payment->amount . '-' . (string)$payment->payment_method_id . '-' . (string)$payment->payment_state_id
        );

        $candidateGroup = $groupedPayments->first(function ($group) use ($startKey) {
            return $group->contains(function ($p) use ($startKey) {
                $k = (int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month;
                return $k === $startKey;
            });
        });

        if (!$candidateGroup) {
            $candidateGroup = $groupedPayments->first(function ($group) use ($startKey, $endKey) {
                return $group->contains(function ($p) use ($startKey, $endKey) {
                    $k = (int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month;
                    return $k >= $startKey && $k <= $endKey;
                });
            });

            if (!$candidateGroup) {
                return collect();
            }
        }

        $result = $candidateGroup
            ->sortBy(fn($p) => ((int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month))
            ->filter(function ($p) use ($startKey, $endKey) {
                $k = (int)$p->paymentPeriod->year * 100 + (int)$p->paymentPeriod->month;
                return $k >= $startKey && $k <= $endKey;
            })
            ->values();

        return $result->isNotEmpty() ? $result : collect();
    }


}
