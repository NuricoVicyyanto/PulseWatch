<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->route('workspace');

        if (! $workspace instanceof Workspace) {
            abort(404);
        }

        $user = $request->user();

        if (! $user || ! $user->belongsToWorkspace($workspace)) {
            abort(403, 'You do not have access to this workspace.');
        }

        $request->session()->put('last_workspace', $workspace->slug);

        return $next($request);
    }
}
