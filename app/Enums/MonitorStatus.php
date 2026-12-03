<?php

namespace App\Enums;

enum MonitorStatus: string
{
    case Operational = 'operational';
    case Degraded = 'degraded';
    case Down = 'down';
    case Recovering = 'recovering';
    case Paused = 'paused';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operational',
            self::Degraded => 'Degraded',
            self::Down => 'Down',
            self::Recovering => 'Recovering',
            self::Paused => 'Paused',
            self::Maintenance => 'Maintenance',
        };
    }

    public function isHealthy(): bool
    {
        return $this === self::Operational || $this === self::Recovering;
    }
}
