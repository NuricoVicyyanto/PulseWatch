<?php

namespace App\Http\Requests\Workspaces;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationChannelRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(['telegram', 'webhook'])],
            'bot_token' => ['nullable', 'required_if:type,telegram', 'string', 'min:10', 'max:200'],
            'chat_id' => ['nullable', 'required_if:type,telegram', 'string', 'max:100'],
            'webhook_url' => ['nullable', 'required_if:type,webhook', 'string', 'url', 'max:2048'],
            'webhook_secret' => ['nullable', 'string', 'max:200'],
        ];
    }
}
