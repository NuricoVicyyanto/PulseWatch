<?php

namespace App\Http\Controllers\Workspaces;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\AnnouncementRequest;
use App\Http\Requests\Workspaces\StatusPageRequest;
use App\Models\StatusPage;
use App\Models\StatusPageAnnouncement;
use App\Models\Workspace;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StatusPageController extends Controller
{
    public function index(Workspace $workspace): Response
    {
        $this->authorize('view', $workspace);

        $pages = $workspace->statusPages()
            ->withCount('monitors')
            ->latest()
            ->get()
            ->map(fn (StatusPage $page): array => [
                'id' => $page->id,
                'name' => $page->name,
                'slug' => $page->slug,
                'is_public' => $page->is_public,
                'monitors_count' => $page->monitors_count,
                'public_url' => route('status.show', ['slug' => $page->slug]),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('StatusPages/Index', [
            'pages' => $pages,
            'canManage' => request()->user()->can('manageStatusPages', $workspace),
        ]);
    }

    public function create(Workspace $workspace): Response
    {
        $this->authorize('manageStatusPages', $workspace);

        return Inertia::render('StatusPages/Form', [
            'page' => null,
            'monitors' => $this->monitorOptions($workspace),
        ]);
    }

    public function store(StatusPageRequest $request, Workspace $workspace, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('manageStatusPages', $workspace);

        $page = $workspace->statusPages()->create($request->safe()->except(['monitors']));

        $page->monitors()->sync($this->monitorPivot($request->input('monitors', [])));

        $audit->log('status_page.created', $workspace, $page, ['name' => $page->name]);

        return redirect()->route('status-pages.index', ['workspace' => $workspace->slug])
            ->with('success', 'Status page created.');
    }

    public function edit(Workspace $workspace, StatusPage $statusPage): Response
    {
        $this->authorize('update', $statusPage);
        abort_unless($statusPage->workspace_id === $workspace->id, 404);

        return Inertia::render('StatusPages/Form', [
            'page' => [
                'id' => $statusPage->id,
                'name' => $statusPage->name,
                'slug' => $statusPage->slug,
                'description' => $statusPage->description,
                'is_public' => $statusPage->is_public,
                'show_incidents' => $statusPage->show_incidents,
                'show_uptime' => $statusPage->show_uptime,
                'monitors' => $statusPage->monitors()->pluck('monitors.id')->all(),
                'announcements' => $statusPage->announcements()->get()->map(fn ($announcement): array => [
                    'id' => $announcement->id,
                    'title' => $announcement->title,
                    'body' => $announcement->body,
                    'type' => $announcement->type,
                    'is_published' => $announcement->is_published,
                    'starts_at' => $announcement->starts_at?->toIso8601String(),
                    'ends_at' => $announcement->ends_at?->toIso8601String(),
                    'created_at' => $announcement->created_at?->toIso8601String(),
                ]),
            ],
            'monitors' => $this->monitorOptions($workspace),
        ]);
    }

    public function update(
        StatusPageRequest $request,
        Workspace $workspace,
        StatusPage $statusPage,
        AuditLogger $audit,
    ): RedirectResponse {
        abort_unless($statusPage->workspace_id === $workspace->id, 404);

        $statusPage->update($request->safe()->except(['monitors']));
        $statusPage->monitors()->sync($this->monitorPivot($request->input('monitors', [])));

        $audit->log('status_page.updated', $workspace, $statusPage, ['name' => $statusPage->name]);

        return redirect()->route('status-pages.index', ['workspace' => $workspace->slug])
            ->with('success', 'Status page updated.');
    }

    public function destroy(Workspace $workspace, StatusPage $statusPage, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $statusPage);
        abort_unless($statusPage->workspace_id === $workspace->id, 404);

        $audit->log('status_page.deleted', $workspace, $statusPage, ['name' => $statusPage->name]);

        $statusPage->delete();

        return back()->with('success', 'Status page deleted.');
    }

    public function storeAnnouncement(
        AnnouncementRequest $request,
        Workspace $workspace,
        StatusPage $statusPage,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('update', $statusPage);
        abort_unless($statusPage->workspace_id === $workspace->id, 404);

        $announcement = $statusPage->announcements()->create($request->validated());

        $audit->log('status_page.announcement_created', $workspace, $announcement, [
            'title' => $announcement->title,
        ]);

        return back()->with('success', 'Announcement published.');
    }

    public function destroyAnnouncement(
        Workspace $workspace,
        StatusPage $statusPage,
        StatusPageAnnouncement $announcement,
        AuditLogger $audit,
    ): RedirectResponse {
        $this->authorize('update', $statusPage);
        abort_unless($statusPage->workspace_id === $workspace->id, 404);
        abort_unless($announcement->status_page_id === $statusPage->id, 404);

        $audit->log('status_page.announcement_deleted', $workspace, $announcement, [
            'title' => $announcement->title,
        ]);

        $announcement->delete();

        return back()->with('success', 'Announcement removed.');
    }

    /**
     * @return array<int, array{id: string, name: string, status: string}>
     */
    private function monitorOptions(Workspace $workspace): array
    {
        return $workspace->monitors()
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->map(fn ($monitor): array => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'status' => $monitor->status->value,
            ])
            ->all();
    }

    /**
     * @param  array<int, string>  $monitorIds
     * @return array<string, array{display_order: int}>
     */
    private function monitorPivot(array $monitorIds): array
    {
        $pivot = [];

        foreach (array_values($monitorIds) as $index => $id) {
            $pivot[$id] = ['display_order' => $index];
        }

        return $pivot;
    }
}
