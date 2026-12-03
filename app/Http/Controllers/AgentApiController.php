<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Monitor;
use App\Services\Monitoring\CheckOutcome;
use App\Services\Monitoring\MonitorCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentApiController extends Controller
{
    public function heartbeat(Request $request): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        return response()->json([
            'agent' => $agent->name,
            'workspace' => $agent->workspace->name,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function claim(Request $request): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        $monitors = $agent->monitors()
            ->where('is_enabled', true)
            ->where(function ($query): void {
                $query->whereNull('next_check_at')->orWhere('next_check_at', '<=', now());
            })
            ->orderBy('next_check_at')
            ->limit(10)
            ->get();

        $jobs = [];

        foreach ($monitors as $monitor) {
            $claimed = Monitor::query()
                ->whereKey($monitor->id)
                ->where('agent_id', $agent->id)
                ->where('is_enabled', true)
                ->where(function ($query): void {
                    $query->whereNull('next_check_at')->orWhere('next_check_at', '<=', now());
                })
                ->update(['next_check_at' => now()->addMinutes($monitor->interval_minutes)]);

            if ($claimed !== 1) {
                continue;
            }

            $jobs[] = [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'url' => $monitor->url,
                'method' => $monitor->method,
                'headers' => $monitor->headers ?? [],
                'body' => $monitor->body,
                'expected_status' => $monitor->expected_status,
                'expected_content' => $monitor->expected_content,
                'timeout_seconds' => $monitor->timeout_seconds,
            ];
        }

        return response()->json(['jobs' => $jobs]);
    }

    public function result(Request $request, Monitor $monitor, MonitorCheckService $checks): JsonResponse
    {
        /** @var Agent $agent */
        $agent = $request->attributes->get('agent');

        if ($monitor->agent_id !== $agent->id) {
            return response()->json(['message' => 'Monitor not found.'], 404);
        }

        $data = $request->validate([
            'successful' => ['required', 'boolean'],
            'status_code' => ['nullable', 'integer', 'between:100,599'],
            'response_time_ms' => ['nullable', 'integer', 'between:0,600000'],
            'error_type' => ['nullable', 'string', 'max:50'],
            'error_message' => ['nullable', 'string', 'max:1000'],
            'ssl' => ['nullable', 'array'],
            'ssl.expires_at' => ['nullable', 'date'],
            'ssl.issuer' => ['nullable', 'string', 'max:255'],
        ]);

        $ssl = null;

        if (! empty($data['ssl']['expires_at'])) {
            $ssl = [
                'expires_at' => $data['ssl']['expires_at'],
                'issuer' => $data['ssl']['issuer'] ?? 'Unknown',
            ];
        }

        $checks->record($monitor, new CheckOutcome(
            successful: (bool) $data['successful'],
            statusCode: $data['status_code'] ?? null,
            responseTimeMs: $data['response_time_ms'] ?? null,
            errorType: $data['error_type'] ?? null,
            errorMessage: $data['error_message'] ?? null,
            ssl: $ssl,
        ));

        return response()->json(['ok' => true], 202);
    }
}
