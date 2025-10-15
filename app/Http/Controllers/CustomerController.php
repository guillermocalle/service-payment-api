<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Responses\ApiResponse;
use App\Services\CustomerService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    protected CustomerService $customerService;

    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    /**
     * @OA\Get(
     *     path="/api/customers",
     *     summary="Get all customers",
     *     tags={"Customers"},
     *     description="Return a list of customers.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Customer List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Customer"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $customers = $this->customerService->getAllCustomers();
            return ApiResponse::success('Customer list', 200, CustomerResource::collection($customers));
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error obtaining the list of customers: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/customers",
     *     summary="Create a new customer",
     *     tags={"Customers"},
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
    public function store(StoreCustomerRequest $request)
    {
        try {
            $customer = $this->customerService->createCustomer($request->validated());
            return ApiResponse::success('Customer created', 201, $customer);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the customer: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/customers/{id}",
     *     summary="To get an specific customer",
     *     tags={"Customers"},
     *     description="Return a specific customer using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the customer",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Customer found",
     *         @OA\JsonContent(ref="#/components/schemas/Customer")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Customer not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $customer = $this->customerService->getCustomerById($id);
            return ApiResponse::success('Customer found', 200, new CustomerResource($customer));
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Customer Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the customer: ' . $e->getMessage(), 500);
        }
    }


    /**
     * @OA\Put(
     *     path="/api/customers/{id}",
     *     summary="Update a customer",
     *     tags={"Customers"},
     *     description="Update a customer using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the customer",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Customer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Customer updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Customer")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Customer not found"
     *     )
     * )
     */
    public function update(UpdateCustomerRequest $request, string $id)
    {
        try {
            $customer = $this->customerService->updateCustomer($id, $request->validated());
            return ApiResponse::success('Customer updated', 200, new CustomerResource($customer));
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the customer: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
