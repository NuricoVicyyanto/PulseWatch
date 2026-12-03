<?php

namespace App\Policies;

use App\Models\StatusPage;
use App\Models\User;

class StatusPagePolicy
{
    public function view(User $user, StatusPage $statusPage): bool
    {
        return $user->belongsToWorkspace($statusPage->workspace);
    }

    public function update(User $user, StatusPage $statusPage): bool
    {
        return $user->roleIn($statusPage->workspace)?->canManageMonitors() ?? false;
    }

    public function delete(User $user, StatusPage $statusPage): bool
    {
        return $user->roleIn($statusPage->workspace)?->canManageMonitors() ?? false;
    }
}
