<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"). Audit append-only dei
 * cambiamenti a un FeatureFlag — stesso pattern di
 * ContentDistributionDraftActivityLog::record(): $actorId sempre
 * esplicito, nessun default che indovini l'attore.
 */
class FeatureFlagActivityLog extends Model
{
    public const ACTION_CREATED = 'created';

    public const ACTION_ENABLED = 'enabled';

    public const ACTION_DISABLED = 'disabled';

    public const ACTION_ROLLED_BACK = 'rolled_back';

    public $timestamps = false;

    protected $table = 'feature_flag_activity_logs';

    protected $fillable = [
        'feature_flag_id', 'action', 'from_enabled', 'to_enabled', 'reason', 'actor_id', 'created_at',
    ];

    protected $casts = [
        'from_enabled' => 'boolean',
        'to_enabled' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function featureFlag(): BelongsTo
    {
        return $this->belongsTo(FeatureFlag::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        FeatureFlag $flag,
        string $action,
        ?bool $fromEnabled,
        ?bool $toEnabled,
        ?string $reason,
        ?int $actorId,
    ): self {
        return static::create([
            'feature_flag_id' => $flag->id,
            'action' => $action,
            'from_enabled' => $fromEnabled,
            'to_enabled' => $toEnabled,
            'reason' => $reason,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}
