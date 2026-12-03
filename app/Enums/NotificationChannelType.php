<?php

namespace App\Enums;

enum NotificationChannelType: string
{
    case Email = 'email';
    case Telegram = 'telegram';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Telegram => 'Telegram',
        };
    }
}
