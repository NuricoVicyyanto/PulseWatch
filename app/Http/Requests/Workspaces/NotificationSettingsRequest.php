<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\NotificationEvent;
use Illuminate\Foundation\Http\FormRequest;

class NotificationSettingsRequest extends FormRequest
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
        $rules = ['events' => ['required', 'array']];

        foreach (NotificationEvent::all() as $event) {
            $rules["events.{$event->value}"] = ['required', 'boolean'];
        }

        return $rules;
    }
}
