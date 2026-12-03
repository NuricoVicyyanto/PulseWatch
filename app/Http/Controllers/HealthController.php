<?php

namespace App\Http\Controllers;

use App\Services\System\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class HealthController extends Controller
{
    public function __invoke(HealthCheckService $health): JsonResponse
    {
        $result = $health->run();

        return response()->json([
            'application' => config('app.name'),
            'environment' => app()->environment(),
            ...$result,
            'timestamp' => now()->toIso8601String(),
        ], $result['status'] === 'ok' ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }
}
