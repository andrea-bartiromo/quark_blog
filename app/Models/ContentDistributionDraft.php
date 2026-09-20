<?php

namespace App\Models;

use App\Services\SocialDistribution\UtmLinkGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"). Bozza di distribuzione
 * (social o newsletter) per un articolo già pubblicato — solo la fase di
 * stesura/approvazione, mai uno stato "published", mai una chiamata
 * provider. Si legga il docblock della migration per il confine con
 * `social_publications` e `CommunicationCampaign`.
 */
class ContentDistributionDraft extends Model
{
    public const CHANNEL_NEWSLETTER = 'newsletter';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_REVIEWED = 'reviewed';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SCHEDULED = 'scheduled';

    /**
     * Ordine sequenziale delle transizioni consentite: un passo alla volta,
     * mai a ritroso, mai saltando uno stato — si legga
     * ContentDistributionDraftService::transition().
     *
     * @var list<string>
     */
    public const STATUS_ORDER = [
        self::STATUS_DRAFT,
        self::STATUS_REVIEWED,
        self::STATUS_APPROVED,
        self::STATUS_SCHEDULED,
    ];

    protected $fillable = [
        'article_id',
        'channel',
        'copy_text',
        'utm_link',
        'cover_image',
        'cover_alt',
        'scheduled_at',
        'status',
        'created_by',
        'reviewed_by',
    ];

    protected $casts = [
        'scheduled_at' => 'date',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ContentDistributionDraftActivityLog::class, 'draft_id')->latest('created_at');
    }

    /**
     * I quattro canali social sono la stessa mappa già usata dal tool
     * "Distribuzione social" (UtmLinkGenerator) — nessuna seconda fonte di
     * verità per gli stessi valori/etichette.
     *
     * @return array<string, string>
     */
    public static function channelOptions(): array
    {
        return UtmLinkGenerator::channelOptions() + [
            self::CHANNEL_NEWSLETTER => 'Newsletter',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_DRAFT => 'Bozza',
            self::STATUS_REVIEWED => 'Revisionata',
            self::STATUS_APPROVED => 'Approvata',
            self::STATUS_SCHEDULED => 'Programmata',
        ];
    }
}
