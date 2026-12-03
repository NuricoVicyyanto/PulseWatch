<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PublicStatusPageController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\Workspaces\AgentController;
use App\Http\Controllers\Workspaces\AnalyticsController;
use App\Http\Controllers\Workspaces\AuditLogController;
use App\Http\Controllers\Workspaces\IncidentController;
use App\Http\Controllers\Workspaces\IntegrationController;
use App\Http\Controllers\Workspaces\InvitationAcceptController;
use App\Http\Controllers\Workspaces\MaintenanceWindowController;
use App\Http\Controllers\Workspaces\MonitorController;
use App\Http\Controllers\Workspaces\NotificationController;
use App\Http\Controllers\Workspaces\SettingsController;
use App\Http\Controllers\Workspaces\StatusPageController;
use App\Http\Controllers\Workspaces\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $slug = session('last_workspace');
    $workspace = auth()->user()->workspaces()
        ->when($slug, fn ($query) => $query->where('slug', $slug))
        ->first()
        ?? auth()->user()->workspaces()->first();

    if (! $workspace) {
        return redirect()->route('workspaces.create');
    }

    return redirect()->route('dashboard', ['workspace' => $workspace->slug]);
})->name('home');

Route::get('/health', HealthController::class)->name('health');
Route::get('/status/{slug}', PublicStatusPageController::class)->name('status.show');

Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('invitations/{token}', InvitationAcceptController::class)->name('invitations.accept');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
});

Route::middleware(['auth', 'verified', 'workspace'])
    ->prefix('workspaces/{workspace:slug}')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('monitors', [MonitorController::class, 'index'])->name('monitors.index');
        Route::get('monitors/create', [MonitorController::class, 'create'])->name('monitors.create');
        Route::post('monitors', [MonitorController::class, 'store'])->name('monitors.store');
        Route::get('monitors/{monitor}', [MonitorController::class, 'show'])->name('monitors.show');
        Route::get('monitors/{monitor}/edit', [MonitorController::class, 'edit'])->name('monitors.edit');
        Route::put('monitors/{monitor}', [MonitorController::class, 'update'])->name('monitors.update');
        Route::delete('monitors/{monitor}', [MonitorController::class, 'destroy'])->name('monitors.destroy');
        Route::patch('monitors/{monitor}/pause', [MonitorController::class, 'pause'])->name('monitors.pause');
        Route::patch('monitors/{monitor}/resume', [MonitorController::class, 'resume'])->name('monitors.resume');
        Route::post('monitors/{monitor}/run', [MonitorController::class, 'run'])->name('monitors.run');
        Route::post('monitors/{monitor}/maintenance', [MaintenanceWindowController::class, 'store'])->name('monitors.maintenance.store');
        Route::delete('monitors/{monitor}/maintenance/{maintenanceWindow}', [MaintenanceWindowController::class, 'destroy'])->name('monitors.maintenance.destroy');

        Route::get('incidents', [IncidentController::class, 'index'])->name('incidents.index');
        Route::get('incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
        Route::post('incidents/{incident}/acknowledge', [IncidentController::class, 'acknowledge'])->name('incidents.acknowledge');
        Route::post('incidents/{incident}/notes', [IncidentController::class, 'storeNote'])->name('incidents.notes.store');

        Route::get('status-pages', [StatusPageController::class, 'index'])->name('status-pages.index');
        Route::get('status-pages/create', [StatusPageController::class, 'create'])->name('status-pages.create');
        Route::post('status-pages', [StatusPageController::class, 'store'])->name('status-pages.store');
        Route::get('status-pages/{status_page}/edit', [StatusPageController::class, 'edit'])->name('status-pages.edit');
        Route::put('status-pages/{status_page}', [StatusPageController::class, 'update'])->name('status-pages.update');
        Route::delete('status-pages/{status_page}', [StatusPageController::class, 'destroy'])->name('status-pages.destroy');
        Route::post('status-pages/{status_page}/announcements', [StatusPageController::class, 'storeAnnouncement'])->name('status-pages.announcements.store');
        Route::delete('status-pages/{status_page}/announcements/{announcement}', [StatusPageController::class, 'destroyAnnouncement'])->name('status-pages.announcements.destroy');

        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::post('team/invitations', [TeamController::class, 'store'])->name('team.invite');
        Route::patch('team/members/{member}', [TeamController::class, 'updateRole'])->name('team.members.update');
        Route::delete('team/members/{member}', [TeamController::class, 'destroy'])->name('team.members.destroy');
        Route::post('team/members/{member}/transfer', [TeamController::class, 'transfer'])->name('team.members.transfer');
        Route::delete('team/invitations/{invitation}', [TeamController::class, 'revoke'])->name('team.invitations.revoke');

        Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
        Route::post('agents', [AgentController::class, 'store'])->name('agents.store');
        Route::post('agents/{agent}/rotate', [AgentController::class, 'rotate'])->name('agents.rotate');
        Route::delete('agents/{agent}', [AgentController::class, 'destroy'])->name('agents.destroy');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::patch('notifications/settings', [NotificationController::class, 'updateSettings'])->name('notifications.settings');
        Route::put('notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences');
        Route::post('notifications/channels', [NotificationController::class, 'store'])->name('notifications.channels.store');
        Route::patch('notifications/channels/{channel}/toggle', [NotificationController::class, 'toggle'])->name('notifications.channels.toggle');
        Route::post('notifications/channels/{channel}/test', [NotificationController::class, 'test'])->name('notifications.channels.test');
        Route::delete('notifications/channels/{channel}', [NotificationController::class, 'destroy'])->name('notifications.channels.destroy');

        Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.index');
        Route::patch('settings/workspace', [SettingsController::class, 'updateWorkspace'])->name('settings.workspace');
        Route::patch('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::delete('settings/workspace', [SettingsController::class, 'destroyWorkspace'])->name('settings.workspace.destroy');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->group(function (): void {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::patch('users/{user}/admin', [AdminController::class, 'toggleAdmin'])->name('admin.users.toggle-admin');
        Route::patch('users/{user}/suspend', [AdminController::class, 'toggleSuspension'])->name('admin.users.suspend');
        Route::post('users/{user}/reset-password', [AdminController::class, 'resetPassword'])->name('admin.users.reset-password');
        Route::delete('users/{user}', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
        Route::delete('workspaces/{workspace}', [AdminController::class, 'destroyWorkspace'])->name('admin.workspaces.destroy');
    });
