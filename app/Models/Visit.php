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

    public static function formatDuration(int $totalSeconds): string
    {
        $totalSeconds = max(0, $totalSeconds);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        if (app()->getLocale() === 'en') {
            if ($hours > 0) {
                return $minutes > 0 ? "{$hours} hr {$minutes} min" : "{$hours} hr";
            }

            if ($minutes > 0) {
                return $seconds > 0 ? "{$minutes} min {$seconds} sec" : "{$minutes} min";
            }

            return "{$seconds} sec";
        }

        if ($hours > 0) {
            return $minutes > 0 ? "{$hours} jam {$minutes} menit" : "{$hours} jam";
        }

        if ($minutes > 0) {
            return $seconds > 0 ? "{$minutes} menit {$seconds} detik" : "{$minutes} menit";
        }

        return "{$seconds} detik";
    }
}
