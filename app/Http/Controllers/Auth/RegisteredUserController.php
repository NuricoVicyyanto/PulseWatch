<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(RegisterRequest $request, WorkspaceService $workspaces): RedirectResponse
    {
        $requiresVerification = (bool) config('pulsewatch.auth.require_email_verification', false);

        [$user, $workspace] = DB::transaction(function () use ($request, $workspaces, $requiresVerification): array {
            $user = User::create([
                ...$request->validated(),
                'email_verified_at' => $requiresVerification ? null : now(),
            ]);

            $workspace = $workspaces->create($user, 'Personal workspace');

            return [$user, $workspace];
        });

        if ($requiresVerification) {
            event(new Registered($user));
        }

        Auth::login($user);

        return redirect()
            ->route('dashboard', ['workspace' => $workspace->slug])
            ->with('success', 'Workspace ready.');
    }
}
