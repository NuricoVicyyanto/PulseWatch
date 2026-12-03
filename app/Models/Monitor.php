<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Monitor extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'workspace_id',
        'agent_id',
        'created_by',
        'name',
        'type',
        'url',
        'method',
        'headers',
        'body',
        'expected_status',
        'expected_content',
        'timeout_seconds',
        'interval_minutes',
        'failure_threshold',
        'recovery_threshold',
        'is_enabled',
        'status',
        'consecutive_failures',
        'consecutive_successes',
        'last_checked_at',
        'next_check_at',
        'ssl_expires_at',
        'ssl_issuer',
    ];

    protected function casts(): array
    {
        return [
            'type' => MonitorType::class,
            'headers' => 'encrypted:array',
            'body' => 'encrypted',
            'status' => MonitorStatus::class,
            'expected_status' => 'integer',
            'timeout_seconds' => 'integer',
            'interval_minutes' => 'integer',
            'failure_threshold' => 'integer',
            'recovery_threshold' => 'integer',
            'is_enabled' => 'boolean',
            'consecutive_failures' => 'integer',
            'consecutive_successes' => 'integer',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<MonitorResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(MonitorResult::class);
    }

    /**
     * @return HasOne<MonitorResult, $this>
     */
    public function latestResult(): HasOne
    {
        return $this->hasOne(MonitorResult::class)->orderByDesc('checked_at');
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /**
     * @return HasMany<MaintenanceWindow, $this>
     */
    public function maintenanceWindows(): HasMany
    {
        return $this->hasMany(MaintenanceWindow::class);
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function isHttps(): bool
    {
        return str_starts_with(strtolower($this->url), 'https://');
    }

    /**
     * Uptime percentage over a period, based on persisted checks.
     */
    public function uptimePercentage(int $days = 30): ?float
    {
        $query = $this->results()
            ->where('checked_at', '>=', now()->subDays($days));

        $total = (clone $query)->count();

        if ($total === 0) {
            return null;
        }

        $up = (clone $query)->whereIn('status', [
            MonitorStatus::Operational->value,
            MonitorStatus::Recovering->value,
        ])->count();

        return round(($up / $total) * 100, 2);
    }
}
