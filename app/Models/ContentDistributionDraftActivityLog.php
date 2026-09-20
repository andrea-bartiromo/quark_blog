<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"). Audit append-only delle
 * transizioni di una ContentDistributionDraft — stesso pattern di
 * CommunicationCampaignActivityLog::record(): $userId sempre esplicito,
 * nessun default che indovini l'attore.
 */
class ContentDistributionDraftActivityLog extends Model
{
    public const ACTION_CREATED = 'created';

    public const ACTION_STATUS_CHANGED = 'status_changed';

    public $timestamps = false;

    protected $table = 'content_distribution_draft_activity_logs';

    protected $fillable = [
        'draft_id', 'action', 'from_status', 'to_status', 'actor_id', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function draft(): BelongsTo
    {
        return $this->belongsTo(ContentDistributionDraft::class, 'draft_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        ContentDistributionDraft $draft,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?int $actorId,
    ): self {
        return static::create([
            'draft_id' => $draft->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}
