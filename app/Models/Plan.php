<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'max_monitors',
        'min_interval_minutes',
        'price_cents',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'max_monitors' => 'integer',
            'min_interval_minutes' => 'integer',
            'price_cents' => 'integer',
            'features' => 'array',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function priceLabel(): string
    {
        return $this->price_cents === 0 ? 'Free' : '$'.number_format($this->price_cents / 100, 0).'/mo';
    }
}
