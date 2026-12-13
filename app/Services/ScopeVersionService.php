<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Models\Project;
use App\Models\ScopeVersion;
use Illuminate\Support\Facades\DB;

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

    /**
     * Lock the draft and send it to the client for approval.
     *
     * @throws \DomainException when the draft cannot be submitted
     */
    public function submitForApproval(ScopeVersion $version, ?int $actorId = null): void
    {
        if ($version->status !== ScopeVersionStatus::Draft) {
            throw new \DomainException('Only a draft scope can be submitted.');
        }

        $hasDeliverable = $version->items()
            ->where('type', ScopeItemType::Deliverable->value)
            ->exists();

        if (! $hasDeliverable) {
            throw new \DomainException('Add at least one deliverable before submitting.');
        }

        DB::transaction(function () use ($version, $actorId) {
            $version->update([
                'status' => ScopeVersionStatus::PendingApproval,
                'submitted_at' => now(),
                'client_note' => null,
            ]);

            $project = $version->project;

            // Only the first scope moves the project to "awaiting approval".
            // A later version belongs to a project that is already running.
            if ($project->status === ProjectStatus::Draft) {
                $project->update(['status' => ProjectStatus::AwaitingApproval]);
            }

            ActivityLogger::log(
                $project,
                'freelancer',
                $actorId,
                'scope_submitted',
                "Scope version {$version->version_number} submitted for client approval."
            );
        });
    }
}
