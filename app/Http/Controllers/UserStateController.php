<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserStateRequest;
use App\Services\UserStateService;
use Illuminate\Http\Request;

class UserStateController extends Controller
{
    public function __construct(
        protected UserStateService $service
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return response()->json($this->service->getAll());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserStateRequest $request)
    {
        $userState = $this->service->create($request->validated());
        return response()->json($userState, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return response()->json($this->service->findById($id));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $userState = $this->service->update($id, $request->validated());
        return response()->json($userState);
    }

}
