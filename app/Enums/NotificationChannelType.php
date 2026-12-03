<?php

namespace App\Enums;

enum NotificationChannelType: string
{
    case Email = 'email';
    case Telegram = 'telegram';
    case Webhook = 'webhook';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Telegram => 'Telegram',
            self::Webhook => 'Webhook',
        };
    }
}
