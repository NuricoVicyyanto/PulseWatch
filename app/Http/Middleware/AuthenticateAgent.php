<?php

namespace App\Http\Middleware;

use App\Models\Agent;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Agent token required.'], 401);
        }

        $agent = Agent::query()
            ->where('token_hash', Agent::hashToken($token))
            ->where('is_active', true)
            ->first();

        if (! $agent) {
            return response()->json(['message' => 'Invalid agent token.'], 401);
        }

        $agent->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ])->save();

        $request->attributes->set('agent', $agent);

        return $next($request);
    }
}
