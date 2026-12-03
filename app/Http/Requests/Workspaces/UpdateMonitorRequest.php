<?php

namespace App\Http\Requests\Workspaces;

class UpdateMonitorRequest extends MonitorRequest
{
    public function authorize(): bool
    {
        $monitor = $this->route('monitor');

        return $monitor && $this->user()?->can('update', $monitor);
    }
}
