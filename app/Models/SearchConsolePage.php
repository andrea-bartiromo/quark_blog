<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Una riga page-only importata dall'export nativo "Pagine" di Search
 * Console. Rimane separata dalle query: non rappresenta e non deduce alcuna
 * relazione query -> pagina.
 */
class SearchConsolePage extends Model
{
    use HasFactory;

    public const REPORT_TYPE_PAGE_ONLY = 'page_only';

    public $timestamps = false;

    protected $fillable = [
        'property',
        'page_url',
        'clicks',
        'impressions',
        'ctr',
        'position',
        'period_start',
        'period_end',
        'device',
        'report_type',
        'import_batch',
        'imported_at',
    ];

    protected $casts = [
        'clicks' => 'integer',
        'impressions' => 'integer',
        'ctr' => 'float',
        'position' => 'float',
        'period_start' => 'date',
        'period_end' => 'date',
        'imported_at' => 'datetime',
    ];
}
