<?php

namespace App\Enums;

enum NotificationEvent: string
{
    case MonitorDown = 'monitor_down';
    case MonitorRecovering = 'monitor_recovering';
    case MonitorOperational = 'monitor_operational';
    case IncidentCreated = 'incident_created';
    case IncidentResolved = 'incident_resolved';
    case SslExpiring = 'ssl_expiring';

    public function label(): string
    {
        return match ($this) {
            self::MonitorDown => 'Monitor is down',
            self::MonitorRecovering => 'Monitor is recovering',
            self::MonitorOperational => 'Monitor is operational',
            self::IncidentCreated => 'Incident created',
            self::IncidentResolved => 'Incident resolved',
            self::SslExpiring => 'SSL certificate expiring',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::MonitorDown => 'A monitor failed and crossed its failure threshold.',
            self::MonitorRecovering => 'A failing monitor is responding again.',
            self::MonitorOperational => 'A monitor recovered and the incident is resolved.',
            self::IncidentCreated => 'A new incident was opened for the workspace.',
            self::IncidentResolved => 'An incident was resolved and service restored.',
            self::SslExpiring => 'An HTTPS certificate is approaching expiration.',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function all(): array
    {
        return self::cases();
    }
}
