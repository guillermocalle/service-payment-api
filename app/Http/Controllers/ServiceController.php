<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Http\Responses\ApiResponse;
use App\Services\ServiceService;
use Illuminate\Http\Request;
use Exception;

class ServiceController extends Controller
{
    protected ServiceService $service;

    public function __construct(ServiceService $service)
    {
        $this->service = $service;
    }

    /**
     * @OA\Get(
     *     path="/api/services",
     *     summary="Get all services",
     *     tags={"Services"},
     *     description="Return a list of services.",
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Service List.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Service"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Unauthenticated")
     *         )
     *     ),
     * )
     */
    public function index()
    {
        try {
            $services = $this->service->getAllServices();
            return ApiResponse::success('Service list.', 200, ServiceResource::collection($services));
        } catch(Exception $e) {
            return ApiResponse::error('Error obtaining the list of services: '.$e->getMessage(), 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/services",
     *     summary="Create a new service",
     *     tags={"Services"},
     *     description="Let create a new service",
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Service")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Service created successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Service")
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function store(StoreServiceRequest $request)
    {
        try {
            $service = $this->service->createService($request->validated());
            return ApiResponse::success('Service created.', 201, $service);
        } catch(\RuntimeException $e) {
            return ApiResponse::error('Error when creating the service.: '.$e->getMessage(), 422);
        }
    }


    /**
     * @OA\Get(
     *     path="/api/services/{id}",
     *     summary="To get an specific service",
     *     tags={"Services"},
     *     description="Return a specific service using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the service",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Service found",
     *         @OA\JsonContent(ref="#/components/schemas/Service")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found"
     *     )
     * )
     */
    public function show(string $id)
    {
        try {
            $service = $this->service->getServiceById($id);
            return ApiResponse::success('Service found', 200, new ServiceResource($service));
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Service Not Found', 404);
        } catch (\Exception $e) {
            return ApiResponse::error('Error obtaining the service: ' . $e->getMessage(), 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/services/{id}",
     *     summary="Update a service",
     *     tags={"Services"},
     *     description="Update a service using its ID",
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID of the service",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/Service")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Service updated successfully",
     *         @OA\JsonContent(ref="#/components/schemas/Service")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found"
     *     )
     * )
     */
    public function update(UpdateServiceRequest $request, string $id)
    {
        try {
            $service = $this->service->updateService($id, $request->validated());
            return ApiResponse::success('Service updated.', 200, new ServiceResource($service));
        } catch (\RuntimeException $e) {
            return ApiResponse::error('Error when updating the service: ' . $e->getMessage(), 422);
        } catch (\Exception $e) {
            return ApiResponse::error('Unexpected error: ' . $e->getMessage(), 500);
        }
    }

}
