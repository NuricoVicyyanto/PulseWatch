<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Services\Workspaces\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class InvitationAcceptController extends Controller
{
    public function __invoke(string $token, InvitationService $invitations): RedirectResponse
    {
        try {
            $workspace = $invitations->accept($token, request()->user());
        } catch (ValidationException $exception) {
            return redirect('/')->withErrors($exception->errors());
        }

        return redirect()->route('dashboard', ['workspace' => $workspace->slug])
            ->with('success', 'Invitation accepted. Welcome to '.$workspace->name.'.');
    }
}
