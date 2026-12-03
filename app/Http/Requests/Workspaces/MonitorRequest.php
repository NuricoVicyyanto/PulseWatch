<?php

namespace App\Http\Requests\Workspaces;

use App\Services\Billing\PlanLimitService;
use App\Services\Monitoring\UnsafeUrlException;
use App\Services\Monitoring\UrlValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class MonitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['website', 'api'])],
            'url' => ['required', 'string', 'max:2048'],
            'method' => ['required', Rule::in(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'])],
            'headers' => ['nullable', 'array', 'max:30'],
            'headers.*.key' => ['nullable', 'string', 'max:100'],
            'headers.*.value' => ['nullable', 'string', 'max:4000'],
            'body' => ['nullable', 'string', 'max:20000'],
            'expected_status' => ['required', 'integer', 'between:100,599'],
            'expected_content' => ['nullable', 'string', 'max:1000'],
            'timeout_seconds' => ['required', 'integer', 'between:1,60'],
            'interval_minutes' => ['required', 'integer', 'between:1,1440'],
            'failure_threshold' => ['required', 'integer', 'between:1,10'],
            'recovery_threshold' => ['required', 'integer', 'between:1,10'],
            'is_enabled' => ['required', 'boolean'],
            'agent_id' => [
                'nullable',
                'uuid',
                Rule::exists('agents', 'id')->where('workspace_id', $this->route('workspace')?->id),
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $workspace = $this->route('workspace');

                if (! $workspace) {
                    return;
                }

                try {
                    $validatorService = filled($this->input('agent_id'))
                        ? UrlValidator::forAgent()
                        : UrlValidator::make();

                    $validatorService->validate((string) $this->input('url'));
                } catch (UnsafeUrlException $exception) {
                    $validator->errors()->add('url', $exception->getMessage());
                }

                try {
                    app(PlanLimitService::class)->assertIntervalAllowed(
                        $workspace,
                        (int) $this->input('interval_minutes'),
                    );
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

    /**
     * @return array<string, mixed>
     */
    public function monitorData(): array
    {
        $data = $this->safe()->except(['headers']);

        $headers = collect($this->input('headers', []))
            ->filter(fn ($header): bool => is_array($header) && filled($header['key'] ?? null))
            ->mapWithKeys(fn (array $header): array => [
                trim((string) $header['key']) => (string) ($header['value'] ?? ''),
            ])
            ->all();

        $data['headers'] = $headers === [] ? null : $headers;

        if (in_array($data['method'], ['GET', 'HEAD'], true)) {
            $data['body'] = null;
        }

        return $data;
    }
}
