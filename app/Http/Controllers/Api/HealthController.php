<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * Check API health status.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'OK',
            'timestamp' => now()->toIso8601String(),
            'version' => '1.0.0'
        ], 'API is healthy');
    }
}
