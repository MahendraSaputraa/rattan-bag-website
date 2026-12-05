<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visit extends Model
{
    protected $fillable = [
        'visit_token',
        'started_at',
        'last_active_at',
        'duration_seconds',
        'page_count',
        'landing_page',
        'locale',
        'device_type',
        'is_bot',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_active_at' => 'datetime',
            'duration_seconds' => 'integer',
            'page_count' => 'integer',
            'is_bot' => 'boolean',
        ];
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(PageView::class);
    }
}
