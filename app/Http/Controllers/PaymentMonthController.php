<?php

namespace App\Http\Controllers;

use App\Http\Resources\PaymentMonthResource;
use App\Http\Responses\ApiResponse;
use App\Services\PaymentMonthService;
use Illuminate\Http\Request;
use \Illuminate\Validation\ValidationException;

class PaymentMonthController extends Controller
{
    protected $paymentMonthService;

    public function __construct(PaymentMonthService $paymentMonthService)
    {
        $this->paymentMonthService = $paymentMonthService;
    }

    /**
     * @OA\Get(
     *     path="/api/payment-months",
     *     summary="Get all payment months",
     *     tags={"Payment Months"},
     *     description="Return a list of payment months.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="PaymentMonth List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/PaymentMonth"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $paymentMonths = $this->paymentMonthService->getAllPaymentMonths();
            return ApiResponse::success(
                'Payment Month list.',
                200,
                PaymentMonthResource::collection($paymentMonths)
            );
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the list of payment months: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/payment-months/{id}",
     *     summary="To get an specific payment month",
     *     tags={"Payment Months"},
     *     description="Return a specific payment month using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the payment month",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment Month found",
     *         @OA\JsonContent(ref="#/components/schemas/PaymentMonth")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Payment Month not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $paymentMonth = $this->paymentMonthService->getPaymentMonthById($id);

            if (!$paymentMonth) {
                throw new \RuntimeException();
            }

            return ApiResponse::success(
                'Payment Month found.',
                200,
                new PaymentMonthResource($paymentMonth)
            );
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Payment Month Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the payment month: ' . $e->getMessage(), 500);
        }
    }

}
