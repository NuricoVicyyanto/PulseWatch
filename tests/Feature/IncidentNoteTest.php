<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\WorkspaceRole;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithWorkspaces;
use Tests\TestCase;

class IncidentNoteTest extends TestCase
{
    use InteractsWithWorkspaces, RefreshDatabase;

    private function incidentFor(Workspace $workspace): Incident
    {
        $monitor = Monitor::factory()->create(['workspace_id' => $workspace->id]);

        return Incident::create([
            'workspace_id' => $workspace->id,
            'monitor_id' => $monitor->id,
            'status' => IncidentStatus::Down,
            'severity' => IncidentSeverity::Major,
            'started_at' => now()->subMinutes(10),
        ]);
    }

    public function test_members_can_add_an_incident_note(): void
    {
        $workspace = $this->makeWorkspace();
        $incident = $this->incidentFor($workspace);

        $this->actingAs($workspace->owner)
            ->post("/workspaces/{$workspace->slug}/incidents/{$incident->id}/notes", [
                'message' => 'Rollback started.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'type' => 'note',
            'message' => 'Rollback started.',
        ]);
    }

    public function test_viewers_cannot_add_notes(): void
    {
        $workspace = $this->makeWorkspace();
        $incident = $this->incidentFor($workspace);
        $viewer = $this->addMember($workspace, WorkspaceRole::Viewer);

        $this->actingAs($viewer)
            ->post("/workspaces/{$workspace->slug}/incidents/{$incident->id}/notes", [
                'message' => 'Not allowed.',
            ])
            ->assertForbidden();
    }
}
