<?php

namespace App\Models;

use App\Enums\AiVerdict;
use App\Enums\ChangeRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChangeRequest extends Model
{
    protected $fillable = [
        'scope_version_id',
        'client_message',
        'ai_verdict',
        'ai_reason',
        'ai_matched_item_id',
        'ai_status',
        'status',
        'title',
        'extra_cost',
        'extra_days',
        'freelancer_note',
        'decided_at',
        'client_signed_name',
        'client_note',
        'client_decided_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_verdict' => AiVerdict::class,
            'status' => ChangeRequestStatus::class,
            'extra_cost' => 'decimal:2',
            'decided_at' => 'datetime',
            'client_decided_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** The approved scope version this request was checked against. */
    public function scopeVersion(): BelongsTo
    {
        return $this->belongsTo(ScopeVersion::class, 'scope_version_id');
    }

    /** The scope item the AI says this request matches (or null). */
    public function matchedItem(): BelongsTo
    {
        return $this->belongsTo(ScopeItem::class, 'ai_matched_item_id');
    }
}
