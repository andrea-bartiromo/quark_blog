<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonalTheme extends Model
{
    use HasFactory;

    protected $fillable = [
        'theme', 'starts_at', 'ends_at', 'enabled', 'priority',
        'manual_disabled_at', 'manual_disabled_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'enabled' => 'boolean',
            'manual_disabled_at' => 'datetime',
            'priority' => 'integer',
        ];
    }

    public function manualDisabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manual_disabled_by');
    }
}
