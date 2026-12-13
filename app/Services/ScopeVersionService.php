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

    /**
     * The client approves the scope. The version is locked and the project starts.
     *
     * @throws \DomainException when the scope cannot be approved any more
     */
    public function clientApprove(ScopeVersion $version, string $signedName, string $ip): void
    {
        DB::transaction(function () use ($version, $signedName, $ip) {
            $version = $this->lockPending($version);
            $project = $version->project;

            $version->update([
                'status' => ScopeVersionStatus::Approved,
                'approved_at' => now(),
                'approved_by_name' => $signedName,
                'approved_by_ip' => $ip,
            ]);

            // Safety: an older approved version can never stay approved next to a newer one.
            ScopeVersion::where('project_id', $project->id)
                ->where('id', '!=', $version->id)
                ->where('status', ScopeVersionStatus::Approved->value)
                ->update(['status' => ScopeVersionStatus::Superseded->value]);

            $project->update(['status' => ProjectStatus::Active]);

            ActivityLogger::log(
                $project,
                'client',
                null,
                'scope_approved',
                "The client approved scope version {$version->version_number} (signed as {$signedName}).",
                ['ip' => $ip]
            );
        });
    }

    /**
     * The client asks for changes. The scope goes back to draft with the note.
     *
     * @throws \DomainException when the scope cannot be changed any more
     */
    public function clientRequestChanges(ScopeVersion $version, string $note, string $ip): void
    {
        DB::transaction(function () use ($version, $note, $ip) {
            $version = $this->lockPending($version);
            $project = $version->project;

            $version->update([
                'status' => ScopeVersionStatus::Draft,
                'client_note' => $note,
                'submitted_at' => null,
            ]);

            if ($project->status === ProjectStatus::AwaitingApproval) {
                $project->update(['status' => ProjectStatus::Draft]);
            }

            ActivityLogger::log(
                $project,
                'client',
                null,
                'scope_changes_requested',
                "The client asked for changes to scope version {$version->version_number}.",
                ['ip' => $ip]
            );
        });
    }

    /**
     * Reload the version with a database lock, so a double click cannot decide it twice.
     *
     * @throws \DomainException
     */
    private function lockPending(ScopeVersion $version): ScopeVersion
    {
        $locked = ScopeVersion::with('project')->lockForUpdate()->findOrFail($version->id);

        if (in_array($locked->project->status, [ProjectStatus::Completed, ProjectStatus::Cancelled], true)) {
            throw new \DomainException('This project is closed.');
        }

        if ($locked->status !== ScopeVersionStatus::PendingApproval) {
            throw new \DomainException('This scope has already been decided or changed.');
        }

        return $locked;
    }
}
