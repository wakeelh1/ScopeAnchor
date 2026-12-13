<?php

namespace App\Models;

use App\Enums\ScopeItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScopeItem extends Model
{
    protected $fillable = [
        'type',
        'title',
        'description',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => ScopeItemType::class,
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ScopeVersion::class, 'scope_version_id');
    }
}
