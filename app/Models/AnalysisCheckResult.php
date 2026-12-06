<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisCheckResult extends Model
{
    public const STATE_DETECTED = 'detected';

    protected $fillable = [
        'analysis_check_run_id',
        'finding_key',
        'domain',
        'technical_state',
        'payload',
        'first_detected_at',
        'last_detected_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'first_detected_at' => 'datetime',
            'last_detected_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AnalysisCheckRun::class, 'analysis_check_run_id');
    }
}
