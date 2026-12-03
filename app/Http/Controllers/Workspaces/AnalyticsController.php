<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function index(Workspace $workspace, Request $request, AnalyticsService $analytics): Response
    {
        $this->authorize('view', $workspace);

        $range = (int) $request->query('range', 30);
        $range = in_array($range, [7, 30, 90], true) ? $range : 30;

        return Inertia::render('Analytics/Index', [
            'range' => $range,
            'overview' => $analytics->overview($workspace, $range),
            'series' => $analytics->series($workspace, $range),
            'breakdown' => $analytics->monitorBreakdown($workspace, $range),
            'incidents' => $analytics->incidentFrequency($workspace, $range),
        ]);
    }
}
