<?php

namespace App\Services\Workspaces;

use App\Enums\NotificationEvent;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class WorkspaceService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(User $owner, string $name): Workspace
    {
        return DB::transaction(function () use ($owner, $name): Workspace {
            $workspace = Workspace::create([
                'name' => $name,
                'owner_id' => $owner->id,
                'settings' => [
                    'notifications' => [
                        'events' => collect(NotificationEvent::all())
                            ->mapWithKeys(fn (NotificationEvent $event): array => [$event->value => true])
                            ->all(),
                    ],
                ],
            ]);

            WorkspaceMember::create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'role' => WorkspaceRole::Owner,
                'joined_at' => now(),
            ]);

            $workspace->subscription()->create([
                'plan_id' => 'free',
                'status' => 'active',
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]);

            $this->audit->log('workspace.created', $workspace, $workspace, ['name' => $workspace->name], $owner);

            return $workspace->refresh();
        });
    }

    public function update(Workspace $workspace, string $name, array $settings = []): Workspace
    {
        $workspace->update([
            'name' => $name,
            'settings' => array_replace_recursive($workspace->settings ?? [], $settings),
        ]);

        $this->audit->log('workspace.updated', $workspace, $workspace, ['name' => $name]);

        return $workspace;
    }
}
