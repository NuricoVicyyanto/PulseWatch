<?php

namespace App\Http\Requests\Workspaces;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StatusPageRequest extends FormRequest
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
        $workspace = $this->route('workspace');
        $statusPage = $this->route('status_page');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:80',
                'alpha_dash',
                Rule::unique('status_pages', 'slug')->ignore($statusPage?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_public' => ['required', 'boolean'],
            'show_incidents' => ['required', 'boolean'],
            'show_uptime' => ['required', 'boolean'],
            'monitors' => ['nullable', 'array', 'max:100'],
            'monitors.*' => [
                'uuid',
                Rule::exists('monitors', 'id')
                    ->where('workspace_id', $workspace?->id)
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}
