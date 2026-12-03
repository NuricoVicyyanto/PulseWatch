<?php

namespace App\Models;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'workspace_id',
        'monitor_id',
        'status',
        'severity',
        'started_at',
        'resolved_at',
        'acknowledged_at',
        'acknowledged_by',
        'failure_count',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'status' => IncidentStatus::class,
            'severity' => IncidentSeverity::class,
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'failure_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * @return HasMany<IncidentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class)->orderBy('occurred_at');
    }

    public function isActive(): bool
    {
        return $this->resolved_at === null;
    }

    public function durationLabel(): string
    {
        $end = $this->resolved_at ?? now();
        $minutes = (int) $this->started_at->diffInMinutes($end);

        if ($minutes < 60) {
            return "{$minutes}m";
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        return $remaining > 0 ? "{$hours}h {$remaining}m" : "{$hours}h";
    }
}
