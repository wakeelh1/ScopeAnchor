<?php

namespace App\Services;

use App\Enums\ScopeVersionStatus;
use App\Models\Project;
use App\Models\ScopeVersion;

class ScopeVersionService
{
    /** Create the next draft scope version for a project (version 1 for a new project). */
    public function createDraft(Project $project): ScopeVersion
    {
        // Query the table directly so the relation's ordering does not break max().
        $next = (int) ScopeVersion::where('project_id', $project->id)->max('version_number') + 1;

        return $project->scopeVersions()->create([
            'version_number' => $next,
            'status' => ScopeVersionStatus::Draft,
        ]);
    }
}
