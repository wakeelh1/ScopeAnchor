<?php

namespace App\Models;

use App\Enums\ScopeVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScopeVersion extends Model
{
    protected $fillable = [
        'version_number',
        'status',
        'change_request_id',
        'client_note',
        'submitted_at',
        'approved_at',
        'approved_by_name',
        'approved_by_ip',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScopeVersionStatus::class,
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScopeItem::class)->orderBy('position')->orderBy('id');
    }

    /** The change request that created this version (null for version 1). */
    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(ChangeRequest::class, 'change_request_id');
    }
}
