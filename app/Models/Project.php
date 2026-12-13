<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ScopeVersionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'client_name',
        'client_email',
        'description',
        'price',
        'currency',
        'deadline',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'deadline' => 'date',
            'status' => ProjectStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVersions(): HasMany
    {
        return $this->hasMany(ScopeVersion::class)->orderBy('version_number');
    }

    /** The one version that is currently approved (or null). */
    public function approvedVersion(): HasOne
    {
        return $this->hasOne(ScopeVersion::class)
            ->where('status', ScopeVersionStatus::Approved->value)
            ->orderByDesc('version_number');
    }

    /** The version being written or waiting for the client (or null). */
    public function openVersion(): HasOne
    {
        return $this->hasOne(ScopeVersion::class)
            ->whereIn('status', [
                ScopeVersionStatus::Draft->value,
                ScopeVersionStatus::PendingApproval->value,
            ])
            ->orderByDesc('version_number');
    }

    public function clientLinks(): HasMany
    {
        return $this->hasMany(ClientLink::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class)->orderByDesc('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->orderByDesc('id');
    }

    /** The newest client link that is not revoked and not expired (or null). */
    public function activeClientLink(): ?ClientLink
    {
        return $this->clientLinks()
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }
}
