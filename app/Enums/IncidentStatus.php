<?php

namespace App\Enums;

enum IncidentStatus: string
{
    case Down = 'down';
    case Degraded = 'degraded';
    case Recovering = 'recovering';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Down => 'Down',
            self::Degraded => 'Degraded',
            self::Recovering => 'Recovering',
            self::Resolved => 'Resolved',
        };
    }

    public function isActive(): bool
    {
        return $this !== self::Resolved;
    }
}
