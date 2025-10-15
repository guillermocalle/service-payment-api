<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Http\Responses\ApiResponse;
use App\Services\PaymentMethodService;
use Illuminate\Http\Request;

/**
 * @OA\Info(
 *     title="API Laravel Documentation",
 *     version="1.0.0",
 *     description="Project Service Payment API Laravel 12 Documentation",
 *     @OA\Contact(
 *         email="example@email.com"
 *     )
 * )
 *
 * @OA\SecurityScheme(
 *     type="http",
 *     securityScheme="bearerAuth",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 *  )
 */
class PaymentMethodController extends Controller
{
    protected $paymentMethodService;

    public function __construct(PaymentMethodService $paymentMethodService)
    {
        $this->paymentMethodService = $paymentMethodService;
    }

    /**
     * @OA\Get(
     *     path="/api/payment-methods",
     *     summary="Get all payment methods",
     *     tags={"Payment Methods"},
     *     description="Return a list of payment methods.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="PaymentMethod List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PaymentMethod"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $paymentMethods = $this->paymentMethodService->getAllPaymentMethods();
            return ApiResponse::success('Payment Method list.', 200, $paymentMethods);
        } catch(\Exception $e) {
            return ApiResponse::error('Error obtaining the list of payment methods: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/payment-methods",
     *     summary="Create a new payment method",
     *     tags={"Payment Methods"},
     *     description="Let create a new payment method",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMethod")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Payment Method created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMethod")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function store(StorePaymentMethodRequest $request)
    {
        try {
            $paymentMethod = $this->paymentMethodService->createPaymentMethod($request->validated());
            return ApiResponse::success('Payment Method created.', 201, $paymentMethod);
        } catch(\Exception $e) {
            return ApiResponse::error('Error when creating the payment method: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/payment-methods/{id}",
     *     summary="To get an specific payment method",
     *     tags={"Payment Methods"},
     *     description="Return a specific payment method using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment method",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Method found",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMethod")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Method not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $paymentMethod = $this->paymentMethodService->getPaymentMethodById($id);
            return ApiResponse::success('Payment Method found', 200, $paymentMethod);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Payment Method Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the payment method: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/payment-methods/{id}",
     *     summary="Update a payment method",
     *     tags={"Payment Methods"},
     *     description="Update a payment method using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment method",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMethod")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Method updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMethod")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Method not found"
     *     )
     * )
     */
    public function update(UpdatePaymentMethodRequest $request, string $id)
    {
        try {
            $paymentMethod = $this->paymentMethodService->updatePaymentMethod($id, $request->validated());
            return ApiResponse::success('Payment Method updated.', 200, $paymentMethod);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the payment method: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
