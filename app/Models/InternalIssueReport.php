<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantiere 88 (programma "100 cantieri Kairus"). Inbox interna per
 * problemi editoriali/tecnici non coperti da nessun flusso automatico
 * esistente — si legga il docblock della migration per il confine con
 * ArticleMaintenanceTask/Project.
 *
 * Cantiere 90: queue_rank — si legga il docblock della migration
 * add_queue_rank_for_priority_queue e di EditorialPriorityQueueService.
 */
class InternalIssueReport extends Model
{
    public const TYPE_EDITORIAL = 'editorial';

    public const TYPE_TECHNICAL = 'technical';

    public const STATUS_OPEN = 'open';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'type',
        'title',
        'description',
        'article_id',
        'status',
        'priority',
        'assigned_to',
        'reported_by',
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

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function scopeOpenOrInProgress(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_PROGRESS]);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_EDITORIAL => 'Editoriale',
            self::TYPE_TECHNICAL => 'Tecnica',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Aperta',
            self::STATUS_IN_PROGRESS => 'In lavorazione',
            self::STATUS_RESOLVED => 'Risolta',
            self::STATUS_DISMISSED => 'Ignorata',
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
