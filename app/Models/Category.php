<?php

namespace App\Models;

use App\Models\Concerns\CatatAktivitas;
use App\Models\Concerns\HasBilingualAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use CatatAktivitas;
    use HasBilingualAttributes;
    use HasFactory;

    protected $fillable = [
        'slug',
        'name_id',
        'name_en',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
