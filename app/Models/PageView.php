<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'visit_id',
        'product_id',
        'page_url',
        'viewed_at',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'viewed_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
