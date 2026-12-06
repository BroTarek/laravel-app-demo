<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

class HeartbeatController extends Controller
{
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