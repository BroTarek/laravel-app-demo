<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;

class HeartbeatController extends Controller
{
    /**
     * @return ApiResponse<array{status: string, timestamp: string}>
     */
    public function __invoke(): ApiResponse
    {
        return ApiResponse::success(
            data: [
                'status' => 'ok',
                'timestamp' => now()->toIso8601String(),
            ],
            message: 'Hello World',
        );
    }
}
