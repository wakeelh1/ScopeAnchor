<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;

class ActivityLogger
{
    /**
     * Write one line in the project history.
     *
     * $actorType is one of: freelancer, client, admin, system.
     */
    public static function log(
        Project $project,
        string $actorType,
        ?int $actorId,
        string $action,
        string $description,
        array $meta = [],
    ): ActivityLog {
        return $project->activityLogs()->create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'description' => $description,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
