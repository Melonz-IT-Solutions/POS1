<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CalendlyBooking extends Model
{
    protected $fillable = [
        'invitee_name',
        'invitee_email',
        'event_type_name',
        'starts_at',
        'ends_at',
        'status',
        'calendly_event_uri',
        'calendly_invitee_uri',
        'cancel_url',
        'reschedule_url',
        'raw_payload',
    ];

    protected $casts = [
        'starts_at'   => 'datetime',
        'ends_at'     => 'datetime',
        'raw_payload' => 'array',
    ];

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $q) use ($term) {
            $q->where('invitee_name', 'like', "%{$term}%")
              ->orWhere('invitee_email', 'like', "%{$term}%");
        });
    }
}
