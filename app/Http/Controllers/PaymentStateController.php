<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentStateRequest;
use App\Http\Requests\UpdatePaymentStateRequest;
use App\Http\Responses\ApiResponse;
use App\Services\PaymentStateService;
use Illuminate\Http\Request;

class PaymentStateController extends Controller
{
    protected $paymentStateService;

    public function __construct(PaymentStateService $paymentStateService)
    {
        $this->paymentStateService = $paymentStateService;
    }

    /**
     * @OA\Get(
     *     path="/api/payment-states",
     *     summary="Get all payment states",
     *     tags={"Payment States"},
     *     description="Return a list of payment states.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="PaymentState List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PaymentState"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $paymentStates = $this->paymentStateService->getAllPaymentStates();
            return ApiResponse::success('Payment State list.', 200, $paymentStates);
        } catch(\Exception $e) {
            return ApiResponse::error('Error obtaining the list of payment states: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/payment-states",
     *     summary="Create a new payment state",
     *     tags={"Payment States"},
     *     description="Let create a new payment state",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentState")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Payment State created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentState")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function store(StorePaymentStateRequest $request)
    {
        try {
            $paymentState = $this->paymentStateService->createPaymentState($request->validated());
            return ApiResponse::success('Payment State created.', 201, $paymentState);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the payment state.: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/payment-states/{id}",
     *     summary="To get an specific payment state",
     *     tags={"Payment States"},
     *     description="Return a specific payment state using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment state",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment State found",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentState")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment State not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $paymentState = $this->paymentStateService->getPaymentStateById($id);
            return ApiResponse::success('Payment State found', 200, $paymentState);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Payment State Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the payment state: ' . $e->getMessage(), 500);
        }

    }

    /**
     * @OA\Put(
     *     path="/api/payment-states/{id}",
     *     summary="Update a payment state",
     *     tags={"Payment States"},
     *     description="Update a payment state using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment state",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentState")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment State updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentState")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment State not found"
     *     )
     * )
     */
    public function update(UpdatePaymentStateRequest $request, string $id)
    {
        try {
            $paymentState = $this->paymentStateService->updatePaymentState($id, $request->validated());
            return ApiResponse::success('Payment State updated.', 200, $paymentState);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the payment state: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
