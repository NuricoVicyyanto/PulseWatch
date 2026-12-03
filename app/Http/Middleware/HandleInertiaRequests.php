<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Services\Billing\PlanLimitService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $workspace = $request->route('workspace');
        $currentWorkspace = null;

        if (! $workspace instanceof Workspace && $user) {
            $workspace = $user->workspaces()
                ->when($request->session()->get('last_workspace'), fn ($query, $slug) => $query->where('slug', $slug))
                ->first()
                ?? $user->workspaces()->first();
        }

        if ($workspace instanceof Workspace && $user?->belongsToWorkspace($workspace)) {
            $summary = app(PlanLimitService::class)->summary($workspace);

            $currentWorkspace = [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'slug' => $workspace->slug,
                'role' => $user->roleIn($workspace)?->value,
                'plan' => [
                    'id' => $summary['plan']->id,
                    'name' => $summary['plan']->name,
                    'max_monitors' => $summary['monitors_limit'],
                    'min_interval_minutes' => $summary['min_interval_minutes'],
                ],
                'monitors_used' => $summary['monitors_used'],
                'monitors_limit' => $summary['monitors_limit'],
            ];
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name', 'PulseWatch'),
            'environment' => app()->environment(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'is_admin' => (bool) $user->is_admin,
                ] : null,
                'workspaces' => $user
                    ? $user->workspaces()
                        ->orderBy('name')
                        ->get()
                        ->map(fn (Workspace $item): array => [
                            'id' => $item->id,
                            'name' => $item->name,
                            'slug' => $item->slug,
                            'role' => $user->roleIn($item)?->value,
                        ])
                        ->values()
                        ->all()
                    : [],
            ],
            'currentWorkspace' => $currentWorkspace,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'agent_token' => fn () => $request->session()->get('agent_token'),
            ],
        ];
    }
}
