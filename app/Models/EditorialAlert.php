<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EditorialAlert extends Model
{
    protected $fillable = ['kind', 'subject_id', 'revision', 'fingerprint', 'finding', 'resolved_at'];

    protected $casts = ['finding' => 'array', 'resolved_at' => 'datetime'];

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    public function scopeUnseenBy(Builder $query, User $user): Builder
    {
        return $query->open()->whereNotExists(function ($receipts) use ($user) {
            $receipts->selectRaw('1')->from('editorial_alert_receipts')
                ->where('user_id', $user->id)->whereColumn('revision', 'editorial_alerts.revision');
        });
    }
}
