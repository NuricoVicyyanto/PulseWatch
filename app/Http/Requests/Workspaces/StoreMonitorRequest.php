<?php

namespace App\Http\Requests\Workspaces;

use App\Services\Billing\PlanLimitService;
use Illuminate\Validation\ValidationException;

class StoreMonitorRequest extends MonitorRequest
{
    public function authorize(): bool
    {
        $workspace = $this->route('workspace');

        return $workspace && $this->user()?->can('manageMonitors', $workspace);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                try {
                    app(PlanLimitService::class)->assertCanAddMonitor($this->route('workspace'));
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $field => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field, $message);
                        }
                    }
                }
            },
        ];
    }
}
