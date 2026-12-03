<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\NotificationEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationPreferenceRequest extends FormRequest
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
            'preferences' => ['required', 'array'],
            'preferences.*.event' => [
                'required',
                Rule::in(array_map(fn (NotificationEvent $event): string => $event->value, NotificationEvent::all())),
            ],
            'preferences.*.email_enabled' => ['required', 'boolean'],
            'preferences.*.telegram_enabled' => ['required', 'boolean'],
        ];
    }
}
