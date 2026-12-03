<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatusPage extends Model
{
    use HasUuids;

    protected $fillable = [
        'workspace_id',
        'name',
        'slug',
        'description',
        'is_public',
        'show_incidents',
        'show_uptime',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'show_incidents' => 'boolean',
            'show_uptime' => 'boolean',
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
     * @return BelongsToMany<Monitor, $this>
     */
    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'status_page_monitors')
            ->withPivot('display_order')
            ->withTimestamps()
            ->orderByPivot('display_order');
    }

    /**
     * @return HasMany<StatusPageAnnouncement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(StatusPageAnnouncement::class)->latest('starts_at');
    }
}
