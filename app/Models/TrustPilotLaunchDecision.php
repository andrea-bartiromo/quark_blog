<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantiere 44 (programma "100 cantieri Kairus"). Audit append-only del
 * passo 6 del protocollo editoriale Trust
 * (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md) — l'UNICO punto in cui un owner
 * editoriale viene assegnato, un contenuto "Cosa sappiamo davvero" viene
 * approvato/revocato, o la decisione GO/NO-GO verso il pilot pubblico
 * reale viene registrata. Si legga App\Services\Trust\TrustPilotLaunchDecisionService
 * per le regole (es. GO possibile solo quando le tre condizioni del NO-GO
 * B-45 sono tutte soddisfatte, verificato lato server, non solo nel form).
 */
class TrustPilotLaunchDecision extends Model
{
    public const ACTION_OWNER_ASSIGNED = 'owner_assigned';

    public const ACTION_CONTENT_APPROVED = 'content_approved';

    public const ACTION_CONTENT_UNAPPROVED = 'content_unapproved';

    public const ACTION_GO = 'go';

    public const ACTION_NO_GO = 'no_go';

    public $timestamps = false;

    protected $fillable = [
        'action', 'owner_id', 'trust_knowledge_statement_id', 'reason', 'actor_id', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function trustKnowledgeStatement(): BelongsTo
    {
        return $this->belongsTo(TrustKnowledgeStatement::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        string $action,
        ?int $ownerId,
        ?int $trustKnowledgeStatementId,
        ?string $reason,
        ?int $actorId,
    ): self {
        return static::create([
            'action' => $action,
            'owner_id' => $ownerId,
            'trust_knowledge_statement_id' => $trustKnowledgeStatementId,
            'reason' => $reason,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }
}
