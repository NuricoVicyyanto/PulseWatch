<?php

namespace App\Policies;

use App\Models\Monitor;
use App\Models\User;

class MonitorPolicy
{
    public function view(User $user, Monitor $monitor): bool
    {
        return $user->belongsToWorkspace($monitor->workspace);
    }

    public function create(User $user, Monitor $monitor): bool
    {
        return $user->roleIn($monitor->workspace)?->canManageMonitors() ?? false;
    }

    public function update(User $user, Monitor $monitor): bool
    {
        return $user->roleIn($monitor->workspace)?->canManageMonitors() ?? false;
    }

    public function delete(User $user, Monitor $monitor): bool
    {
        return $user->roleIn($monitor->workspace)?->canManageMonitors() ?? false;
    }

    public function run(User $user, Monitor $monitor): bool
    {
        return $user->roleIn($monitor->workspace)?->canManageMonitors() ?? false;
    }
}
