<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorResult extends Model
{
    use HasUuids;

    protected $fillable = [
        'workspace_id',
        'monitor_id',
        'checked_at',
        'status',
        'status_code',
        'response_time_ms',
        'error_type',
        'error_message',
        'ssl_expires_at',
        'ssl_issuer',
    ];

    protected function casts(): array
    {
        return [
            'status' => MonitorStatus::class,
            'status_code' => 'integer',
            'response_time_ms' => 'integer',
            'checked_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
