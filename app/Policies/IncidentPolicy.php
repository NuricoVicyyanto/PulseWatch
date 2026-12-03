<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    public function view(User $user, Incident $incident): bool
    {
        return $user->belongsToWorkspace($incident->workspace);
    }

    public function acknowledge(User $user, Incident $incident): bool
    {
        return $user->roleIn($incident->workspace)?->canManageMonitors() ?? false;
    }
}
