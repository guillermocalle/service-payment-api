<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCoinRequest;
use App\Http\Requests\UpdateCoinRequest;
use App\Http\Responses\ApiResponse;
use App\Services\CoinService;
use Illuminate\Http\Request;

class CoinController extends Controller
{
    protected CoinService $coinService;

    public function __construct(CoinService $coinService)
    {
        $this->coinService = $coinService;
    }

    /**
     * @OA\Get(
     *     path="/api/coins",
     *     summary="Get all coins",
     *     tags={"Coins"},
     *     description="Return a list of coins.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Coin List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Coin"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $coins = $this->coinService->getAllCoins();
            return ApiResponse::success('Coin list.', 200, $coins);
        } catch(\Exception $e) {
            return ApiResponse::error('Error obtaining the list of coins: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/coins",
     *     summary="Create a new coin",
     *     tags={"Coins"},
     *     description="Let create a new coin",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Coin")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Coin created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Coin")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     )
     * )
     */
    public function store(StoreCoinRequest $request)
    {
        try {
            $coin = $this->coinService->createCoin($request->validated());
            return ApiResponse::success('Coin created.', 201, $coin);
        } catch(\Exception $e) {
            return ApiResponse::error('Error when creating the coin.: '.$e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/coins/{id}",
     *     summary="To get an specific coin",
     *     tags={"Coins"},
     *     description="Return a specific coin using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the coin",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Coin found",
     *         @OA\JsonContent(ref="#/components/schemas/Coin")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Coin not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $coin = $this->coinService->getCoinById($id);
            return ApiResponse::success('Coin found', 200, $coin);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Coin Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the coin: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/coins/{id}",
     *     summary="Update a coin",
     *     tags={"Coins"},
     *     description="Update a coin using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the coin",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Coin")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Coin updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Coin")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Coin not found"
     *     )
     * )
     */
    public function update(UpdateCoinRequest $request, string $id)
    {
        try {
            $coin = $this->coinService->updateCoin($id, $request->validated());
            return ApiResponse::success('Coin updated.', 200, $coin);
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the coin: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
