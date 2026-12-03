<?php

namespace App\Services\Workspaces;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMember;
use App\Notifications\WorkspaceInvitationNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function invite(Workspace $workspace, User $inviter, string $email, WorkspaceRole $role): WorkspaceInvitation
    {
        $email = strtolower(trim($email));

        if ($role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['role' => 'Ownership must be transferred explicitly.']);
        }

        if (! $inviter->roleIn($workspace)?->atLeast(WorkspaceRole::Admin)) {
            abort(403);
        }

        if (! in_array($role, $inviter->roleIn($workspace)->assignableRoles(), true)) {
            throw ValidationException::withMessages(['role' => 'You cannot assign that role.']);
        }

        $existingUser = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($existingUser && $workspace->hasMember($existingUser)) {
            throw ValidationException::withMessages(['email' => 'That user is already a member of this workspace.']);
        }

        $invitation = DB::transaction(function () use ($workspace, $inviter, $email, $role): WorkspaceInvitation {
            $invitation = WorkspaceInvitation::query()
                ->where('workspace_id', $workspace->id)
                ->whereRaw('lower(email) = ?', [$email])
                ->first();

            $attributes = [
                'role' => $role,
                'token' => Str::random(64),
                'invited_by' => $inviter->id,
                'expires_at' => now()->addDays(7),
                'accepted_at' => null,
            ];

            if ($invitation) {
                $invitation->update($attributes);
            } else {
                $invitation = WorkspaceInvitation::create([
                    'workspace_id' => $workspace->id,
                    'email' => $email,
                    ...$attributes,
                ]);
            }

            $this->audit->log('workspace.member_invited', $workspace, $invitation, [
                'email' => $email,
                'role' => $role->value,
            ], $inviter);

            return $invitation;
        });

        if ($existingUser) {
            $existingUser->notify(new WorkspaceInvitationNotification($invitation));
        }

        return $invitation;
    }

    public function accept(string $token, User $user): Workspace
    {
        return DB::transaction(function () use ($token, $user): Workspace {
            $invitation = WorkspaceInvitation::query()
                ->where('token', $token)
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isPending()) {
                throw ValidationException::withMessages(['invitation' => 'This invitation is invalid or has expired.']);
            }

            if (strtolower($user->email) !== strtolower($invitation->email)) {
                throw ValidationException::withMessages([
                    'invitation' => 'This invitation was issued to a different email address.',
                ]);
            }

            WorkspaceMember::query()->firstOrCreate(
                [
                    'workspace_id' => $invitation->workspace_id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $invitation->role,
                    'invited_by' => $invitation->invited_by,
                    'joined_at' => now(),
                ],
            );

            $invitation->update(['accepted_at' => now()]);

            $workspace = $invitation->workspace;

            $this->audit->log('workspace.invitation_accepted', $workspace, $invitation, [], $user);

            return $workspace;
        });
    }

    public function revoke(Workspace $workspace, WorkspaceInvitation $invitation): void
    {
        $invitation->delete();

        $this->audit->log('workspace.invitation_revoked', $workspace, $invitation, [
            'email' => $invitation->email,
        ]);
    }
}
