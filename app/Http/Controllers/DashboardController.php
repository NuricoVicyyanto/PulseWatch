<?php

namespace App\Http\Controllers;

use App\Services\System\HealthCheckService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(HealthCheckService $health): Response
    {
        return Inertia::render('Dashboard/Overview', [
            'health' => $health->run(),
            'stats' => [
                'monitors' => 0,
                'operational' => 0,
                'incidents' => 0,
                'uptime' => null,
                'avg_response_ms' => null,
            ],
            'recentChecks' => [],
        ]);
    }
}
