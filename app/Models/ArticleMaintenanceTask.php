<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"). Coda con owner/priorità
 * per i candidati alla revisione stagionale emersi dal Cantiere 76
 * (EvergreenSeasonalAuditService) — vedi EditorialMaintenanceQueueService
 * per come vengono creati. Un record per articolo (vincolo unique a
 * livello di schema): nessun log, nessuna riapertura automatica.
 *
 * Cantiere 90: queue_rank — si legga il docblock della migration
 * add_queue_rank_for_priority_queue e di EditorialPriorityQueueService.
 */
class ArticleMaintenanceTask extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_DISMISSED = 'dismissed';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'article_id',
        'tier',
        'status',
        'priority',
        'assigned_to',
        'note',
        'resolved_at',
        'queue_rank',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'queue_rank' => 'integer',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'In coda',
            self::STATUS_DONE => 'Risolto',
            self::STATUS_DISMISSED => 'Ignorato',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => 'Bassa',
            self::PRIORITY_MEDIUM => 'Media',
            self::PRIORITY_HIGH => 'Alta',
        ];
    }
}
