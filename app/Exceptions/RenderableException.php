<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class RenderableException extends Exception
{
    public function render($request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
        ], 422);
    }
}
