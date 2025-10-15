<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentPeriodRequest;
use App\Http\Requests\UpdatePaymentPeriodRequest;
use App\Http\Responses\ApiResponse;
use App\Services\PaymentPeriodService;
use Illuminate\Http\Request;

class PaymentPeriodController extends Controller
{
    protected $paymentPeriodService;

    public function __construct(PaymentPeriodService $paymentPeriodService)
    {
        $this->paymentPeriodService = $paymentPeriodService;
    }

    /**
     * @OA\Get(
     *     path="/api/payment-periods",
     *     summary="Get all payment periods",
     *     tags={"Payment Periods"},
     *     description="Return a list of payment periods.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="PaymentPeriod List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PaymentPeriod"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $paymentPeriods = $this->paymentPeriodService->getAllPaymentPeriods();
            return ApiResponse::success('Payment Period list.', 200, $paymentPeriods);
        } catch(\Exception $e) {
            return ApiResponse::error('Error obtaining the list of payment periods: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/payment-periods",
     *     summary="Create a new payment period",
     *     tags={"Payment Periods"},
     *     description="Let create a new payment period",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentPeriod")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Payment Period created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentPeriod")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function store(StorePaymentPeriodRequest $request)
    {
        try {
            $paymentPeriod = $this->paymentPeriodService->createPaymentPeriod($request->validated());
            return ApiResponse::success('Payment Period created.', 201, $paymentPeriod);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the payment period.: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/payment-periods/{id}",
     *     summary="To get an specific payment period",
     *     tags={"Payment Periods"},
     *     description="Return a specific payment period using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment period",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Period found",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentPeriod")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Period not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $paymentPeriod = $this->paymentPeriodService->getPaymentPeriodById($id);
            return ApiResponse::success('Payment Period found', 200, $paymentPeriod);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Payment Period Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the payment period: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/payment-periods/{id}",
     *     summary="Update a payment period",
     *     tags={"Payment Periods"},
     *     description="Update a payment period using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment period",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/PaymentPeriod")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Period updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentPeriod")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Period not found"
     *     )
     * )
     */
    public function update(UpdatePaymentPeriodRequest $request, string $id)
    {
        try {
            $paymentPeriod = $this->paymentPeriodService->updatePaymentPeriod($id, $request->validated());
            return ApiResponse::success('Payment Period updated.', 200, $paymentPeriod);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the payment period: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
