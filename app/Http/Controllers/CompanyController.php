<?php

namespace App\Http\Controllers;

use App\Exceptions\NotFoundException;
use App\Exceptions\RenderableException;
use App\Http\Requests\StoreAnnualPaymentMonthRequest;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\StoreNewCustomerRequest;
use App\Http\Requests\StorePaymentMonthRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Requests\UpdatePaymentMonthRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\PaymentMonthResource;
use App\Http\Responses\ApiResponse;
use App\Services\CompanyService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    protected CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    /**
     * @OA\Get(
     *     path="/api/companies",
     *     summary="Get all companies",
     *     tags={"Companies"},
     *     description="Return a list of companies.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Company List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $companies = $this->companyService->getAllCompanies();
            return ApiResponse::success('Company list.', 200, CompanyResource::collection($companies));
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error obtaining the list of companies: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/companies",
     *     summary="Create a new company",
     *     tags={"Companies"},
     *     description="Let create a new company",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Company")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Company created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Company")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function store(StoreCompanyRequest $request)
    {
        try {
            $company = $this->companyService->createCompany($request->validated());
            return ApiResponse::success('Company created', 201, $company);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the company: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/companies/{id}",
     *     summary="To get an specific company",
     *     tags={"Companies"},
     *     description="Return a specific company using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the company",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company found",
     *         @OA\JsonContent(ref="#/components/schemas/Company")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $company = $this->companyService->getCompanyById($id);
            return ApiResponse::success('Company found', 200, new CompanyResource($company));
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Company Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the company: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/companies/{id}",
     *     summary="Update a company",
     *     tags={"Companies"},
     *     description="Update a company using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the company",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Company")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Company")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found"
     *     )
     * )
     */
    public function update(UpdateCompanyRequest $request, string $id)
    {
        try {
            $company = $this->companyService->updateCompany($id, $request->validated());
            return ApiResponse::success('Company updated successfully.', 200, new CompanyResource($company));
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error('Company not found.', 404);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the company: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/companies/payment-months",
     *     summary="Create a new payment month",
     *     tags={"Companies"},
     *     description="Let create a new payment month",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Payment Month created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function createPaymentMonth(StorePaymentMonthRequest $request)
    {
        try {
            $paymentMonth = $this->companyService->createPaymentMonthOrPartial($request->validated());
            return ApiResponse::success('Payment month created', 201, $paymentMonth);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when creating the payment month: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/companies/payment-months/annual",
     *     summary="Create 12 payment months for an annual payment",
     *     tags={"Companies"},
     *     description="Registers an annual payment by creating 12 monthly payment records.",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Annual Payment Months created successfully",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(ref="#/components/schemas/PaymentMonth")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function createAnnualPayment(StoreAnnualPaymentMonthRequest $request)
    {
        try {
            $payments = $this->companyService->createAnnualPayment($request->validated());
            return ApiResponse::success('Payment annual created', 201, $payments);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when creating the payment annual: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/companies/{company}/{customer}",
     *     summary="Delete customer and remove from company",
     *     tags={"Companies"},
     *     description="Remove a customer from a company and delete the customer.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         description="ID of the company",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         description="ID of the customer to remove from the company",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Customer successfully removed from the company"
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request or validation error, customer or company not found."
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company or Customer not found."
     *     )
     * )
     */
    public function deleteCustomer($companyId, $customerId)
    {
        try {
            $customer = $this->companyService->deleteCustomer($companyId, $customerId);
            return ApiResponse::success('Customer successfully removed from company.', 200, $customer);
        } catch(\Exception $e) {
            return ApiResponse::error('Error when deleting the customer: '.$e->getMessage(), 404);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/companies/customers",
     *     summary="Register multiple customers for a company with their services and payment months",
     *     tags={"Companies"},
     *     description="Registers customers under a company, assigns services and their corresponding monthly payments.",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="company",
     *                 type="object",
     *                 required={"id"},
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="MyCompany"),
     *                 @OA\Property(property="phone", type="string", example="+591 60123321"),
     *                 @OA\Property(property="address", type="string", example="Av. Panamericana 12"),
     *                 @OA\Property(
     *                     property="customers",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         required={"full_name", "phone", "monthly_due_date", "services"},
     *                         @OA\Property(property="full_name", type="string", example="Javier Sanchez"),
     *                         @OA\Property(property="phone", type="string", example="+591 65222111"),
     *                         @OA\Property(property="monthly_due_date", type="string", format="date", example="2024-09-15"),
     *                         @OA\Property(
     *                             property="services",
     *                             type="array",
     *                             @OA\Items(
     *                                 type="object",
     *                                 required={"id", "name", "price", "coin", "payment"},
     *                                 @OA\Property(property="id", type="integer", example=2),
     *                                 @OA\Property(property="name", type="string", example="Diseñador"),
     *                                 @OA\Property(property="price", type="number", format="float", example=1000),
     *                                 @OA\Property(
     *                                     property="coin",
     *                                     type="object",
     *                                     @OA\Property(property="id", type="integer", example=1),
     *                                     @OA\Property(property="name", type="string", example="BS")
     *                                 ),
     *                                 @OA\Property(
     *                                     property="payment",
     *                                     type="object",
     *                                     @OA\Property(property="amount", type="number", format="float", example=1000),
     *                                     @OA\Property(
     *                                         property="payment_period",
     *                                         type="object",
     *                                         @OA\Property(property="month", type="integer", example=6),
     *                                         @OA\Property(property="year", type="integer", example=2024)
     *                                     ),
     *                                     @OA\Property(
     *                                         property="payment_method",
     *                                         type="object",
     *                                         @OA\Property(property="id", type="integer", example=1),
     *                                         @OA\Property(property="method_name", type="string", example="Cash")
     *                                     ),
     *                                     @OA\Property(
     *                                         property="payment_state",
     *                                         type="object",
     *                                         @OA\Property(property="id", type="integer", example=2),
     *                                         @OA\Property(property="state_name", type="string", example="Paid")
     *                                     )
     *                                 )
     *                             )
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Customers and payments successfully created"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Bad request"
     *      ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     ),
     * )
     */
    public function newCustomer(StoreNewCustomerRequest $request)
    {
        try {
            $customer = $this->companyService->newCustomer($request->validated());
            return ApiResponse::success('Customer created in company, with service and payment month', 201, $customer);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the customer: '.$e->getMessage(), 422);
        }
    }


    /**
     * @OA\Get(
     *     path="/api/companies/{company}/{customer}/{service}/{month}/{year}/payment-receipt",
     *     summary="Export payment receipt PDF",
     *     tags={"Companies"},
     *     description="Generate and download a PDF receipt for the payment of a customer for a specific service, month and year.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         required=true,
     *         description="ID of the company",
     *         @OA\Schema(type="integer", example=1)
     *      ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         required=true,
     *         description="ID of the customer",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         required=true,
     *         description="ID of the service",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *          name="month",
     *          in="path",
     *          required=true,
     *          description="Month of the payment",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *     @OA\Parameter(
     *         name="year",
     *         in="path",
     *         required=true,
     *         description="Year of the payment",
     *         @OA\Schema(type="integer", example=2025)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="PDF receipt successfully generated",
     *         @OA\MediaType(
     *             mediaType="application/pdf"
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment month not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function exportReceipt(int $companyId, int $customerId, int $serviceId, int $month, int $year)
    {
        try {
            return $this->companyService->generatePaymentReceipt($companyId, $customerId, $serviceId, $month, $year);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error exporting monthly payment: ' . $e->getMessage(), 404);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/companies/{company}/{customer}/{service}/{month}/{year}/payment-receipt-image",
     *     summary="Export payment receipt Image",
     *     tags={"Companies"},
     *     description="Generate and download a Image receipt for the payment of a customer for a specific service, month and year.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         required=true,
     *         description="ID of the company",
     *         @OA\Schema(type="integer", example=2)
     *      ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         required=true,
     *         description="ID of the customer",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         required=true,
     *         description="ID of the service",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *          name="month",
     *          in="path",
     *          required=true,
     *          description="Month of the payment",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *     @OA\Parameter(
     *         name="year",
     *         in="path",
     *         required=true,
     *         description="Year of the payment",
     *         @OA\Schema(type="integer", example=2025)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image receipt successfully generated",
     *         @OA\MediaType(
     *             mediaType="image/png"
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment month not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function exportReceiptImage(int $companyId, int $customerId, int $serviceId, int $month, int $year)
    {
        try {
            return $this->companyService->generatePaymentReceiptImage($companyId, $customerId, $serviceId, $month, $year);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error exporting monthly payment image: ' . $e->getMessage(), 404);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/companies/{company}/{customer}/{service}/{startMonth}/{startYear}/{endMonth}/{endYear}/annual-payment-receipt",
     *     summary="Export annual payment receipt PDF",
     *     tags={"Companies"},
     *     description="Generate and download a PDF receipt for the annual payment of a customer for a specific service and period.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         required=true,
     *         description="ID of the company",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         required=true,
     *         description="ID of the customer",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         required=true,
     *         description="ID of the service",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *         name="startMonth",
     *         in="path",
     *         required=true,
     *         description="Start month of the annual payment period",
     *         @OA\Schema(type="integer", example=7)
     *     ),
     *     @OA\Parameter(
     *         name="startYear",
     *         in="path",
     *         required=true,
     *         description="Start year of the annual payment period",
     *         @OA\Schema(type="integer", example=2021)
     *     ),
     *     @OA\Parameter(
     *         name="endMonth",
     *         in="path",
     *         required=true,
     *         description="End month of the annual payment period",
     *         @OA\Schema(type="integer", example=6)
     *     ),
     *     @OA\Parameter(
     *         name="endYear",
     *         in="path",
     *         required=true,
     *         description="End year of the annual payment period",
     *         @OA\Schema(type="integer", example=2022)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="PDF receipt successfully generated",
     *         @OA\MediaType(
     *             mediaType="application/pdf"
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Annual payment not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function exportAnnualPaymentReceipt(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear)
    {
        try {
            return $this->companyService->generateAnnualPaymentReceipt($companyId, $customerId, $serviceId, $startMonth, $startYear, $endMonth, $endYear);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error exporting annual payment: ' . $e->getMessage(), 422);
        }
        catch (NotFoundException $e) {
            return ApiResponse::error('Error exporting annual payment: ' . $e->getMessage(), 404);
        }
    }


    /**
     * @OA\Get(
     *     path="/api/companies/{company}/{customer}/{service}/{startMonth}/{startYear}/{endMonth}/{endYear}/annual-payment-receipt-image",
     *     summary="Export annual payment receipt Image",
     *     tags={"Companies"},
     *     description="Generate and download an image receipt for the annual payment of a customer for a specific service and period.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         required=true,
     *         description="ID of the company",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         required=true,
     *         description="ID of the customer",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         required=true,
     *         description="ID of the service",
     *         @OA\Schema(type="integer", example=2)
     *     ),
     *     @OA\Parameter(
     *         name="startMonth",
     *         in="path",
     *         required=true,
     *         description="Start month of the annual payment",
     *         @OA\Schema(type="integer", example=7)
     *     ),
     *     @OA\Parameter(
     *         name="startYear",
     *         in="path",
     *         required=true,
     *         description="Start year of the annual payment",
     *         @OA\Schema(type="integer", example=2021)
     *     ),
     *     @OA\Parameter(
     *         name="endMonth",
     *         in="path",
     *         required=true,
     *         description="End month of the annual payment",
     *         @OA\Schema(type="integer", example=6)
     *     ),
     *     @OA\Parameter(
     *         name="endYear",
     *         in="path",
     *         required=true,
     *         description="End year of the annual payment",
     *         @OA\Schema(type="integer", example=2022)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image receipt successfully generated",
     *         @OA\MediaType(
     *             mediaType="image/png"
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Annual payment not found"
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error"
     *     )
     * )
     */
    public function exportAnnualPaymentReceiptImage(int $companyId, int $customerId, int $serviceId, int $startMonth, int $startYear, int $endMonth, int $endYear)
    {
        try {
            return $this->companyService->generateAnnualPaymentReceiptImage($companyId, $customerId, $serviceId, $startMonth, $startYear, $endMonth, $endYear);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error exporting annual payment image: ' . $e->getMessage(), 422);
        }
        catch (NotFoundException $e) {
            return ApiResponse::error('Error exporting annual payment image: ' . $e->getMessage(), 404);
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/companies/{company}/{customer}/{service}/{month}/{year}",
     *     summary="Delete a payment-month",
     *     tags={"Companies"},
     *     description="Delete a payment-month using the service, month and year",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *          name="company",
     *          in="path",
     *          description="Company ID",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *        ),
     *     @OA\Parameter(
     *          name="customer",
     *          in="path",
     *          description="Customer ID",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *       ),
     *     @OA\Parameter(
     *          name="service",
     *          in="path",
     *          description="Service ID",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *     @OA\Parameter(
     *           name="month",
     *           in="path",
     *           description="Month of the payment",
     *           required=true,
     *           @OA\Schema(type="integer", example=4)
     *       ),
     *     @OA\Parameter(
     *          name="year",
     *          in="path",
     *          description="Year of the payment",
     *          required=true,
     *          @OA\Schema(type="integer", example=2024)
     *      ),
     *     @OA\Response(
     *         response=200,
     *         description=""
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="PaymentMonth not found"
     *     )
     * )
     */
    public function destroyMonth($company, $customerId, $serviceId, $month, $year)
    {
        try {
            $this->companyService->deletePaymentMonth($company, $customerId, $serviceId, $month, $year);
            return ApiResponse::success('Payment Month successfully deleted.', 200);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when deleting the payment month: '.$e->getMessage(), 404);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/companies/{company}/{customer}/{service}/{year}",
     *     summary="Delete all monthly payments for a given year",
     *     tags={"Companies"},
     *     description="Deletes all 12 monthly payments for a specific service and year, if all are in 'Paid' state.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *      ),
     *     @OA\Parameter(
     *         name="customer",
     *         in="path",
     *         description="Customer ID",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         description="ID of the service",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="year",
     *         in="path",
     *         description="Year of the annual payment",
     *         required=true,
     *         @OA\Schema(type="integer", example=2024)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Annual payments successfully deleted."
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid request or not all months are in 'Paid' state."
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service or PaymentPeriods not found."
     *     )
     * )
     */
    public function destroyAnnual($companyId, $customerId, $serviceId, $startYear)
    {
        try {
            $this->companyService->deleteAnnualPayment($companyId, $customerId, $serviceId, $startYear);
            return ApiResponse::success('Annual Payment successfully deleted.', 200);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when deleting the annual payment: '.$e->getMessage(), 404);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/companies/payment-months/update",
     *     summary="Update a payment month",
     *     tags={"Companies"},
     *     description="Update a payment month using company, customer, service, month and year as identifiers",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Month updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Month not found"
     *     )
     * )
     */
    public function updatePaymentMonth(UpdatePaymentMonthRequest $request)
    {
        try {
            $updatePayments = $this->companyService->updatePaymentMonth($request->validated());
            return ApiResponse::success('Payments updated successfully.', 200, PaymentMonthResource::collection($updatePayments));
        } catch (ModelNotFoundException $e) {
            return ApiResponse::error('Payment month not found.', 404);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the payments: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/companies/create-customer",
     *     summary="Create a new customer",
     *     tags={"Companies"},
     *     description="Let create a new customer",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Customer")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Customer created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Customer")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function createCustomer(StoreCustomerRequest $request)
    {
        try {
            $customer = $this->companyService->createCustomer($request->validated());
            return ApiResponse::success('Customer created', 201, $customer);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the customer: '.$e->getMessage(), 422);
        }
    }

}
