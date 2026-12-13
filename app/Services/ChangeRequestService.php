<?php

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Models\ScopeVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChangeRequestService
{
    public function __construct(private ScopeCheckService $checker)
    {
    }

    /**
     * The freelancer pastes a client message. The AI gives a suggestion and we save both.
     *
     * @throws \DomainException
     */
    public function createFromMessage(Project $project, string $message, ?int $actorId = null): ChangeRequest
    {
        if (in_array($project->status, [ProjectStatus::Completed, ProjectStatus::Cancelled], true)) {
            throw new \DomainException('This project is closed.');
        }

        $approved = $project->approvedVersion()->with('items')->first();

        if (! $approved) {
            throw new \DomainException('The scope must be approved by the client before you can check requests.');
        }

        // The AI call is slow, so it runs before the database work.
        $result = $this->checker->check($approved, $message);

        return DB::transaction(function () use ($project, $approved, $message, $result, $actorId) {
            $changeRequest = $project->changeRequests()->create([
                'scope_version_id' => $approved->id,
                'client_message' => $message,
                'ai_verdict' => $result['verdict'],
                'ai_reason' => $result['reason'],
                'ai_matched_item_id' => $result['matched_item_id'],
                'ai_status' => $result['status'],
                'status' => ChangeRequestStatus::PendingReview,
            ]);

            ActivityLogger::log(
                $project,
                'freelancer',
                $actorId,
                'change_request_created',
                $result['status'] === 'ok'
                    ? "New client request checked. AI suggestion: {$result['verdict']->label()}."
                    : 'New client request saved. The AI check was not available.',
                ['change_request_id' => $changeRequest->id]
            );

            return $changeRequest;
        });
    }

    /**
     * Run the AI check again on a request that is still waiting for the freelancer.
     *
     * @throws \DomainException
     */
    public function recheck(ChangeRequest $changeRequest, ?int $actorId = null): ChangeRequest
    {
        if ($changeRequest->status !== ChangeRequestStatus::PendingReview) {
            throw new \DomainException('This request has already been decided.');
        }

        $version = $changeRequest->scopeVersion()->with('items')->firstOrFail();

        $result = $this->checker->check($version, $changeRequest->client_message);

        $changeRequest->update([
            'ai_verdict' => $result['verdict'],
            'ai_reason' => $result['reason'],
            'ai_matched_item_id' => $result['matched_item_id'],
            'ai_status' => $result['status'],
        ]);

        ActivityLogger::log(
            $changeRequest->project,
            'freelancer',
            $actorId,
            'change_request_rechecked',
            'The AI check was run again on a client request.',
            ['change_request_id' => $changeRequest->id]
        );

        return $changeRequest;
    }

    /**
     * The freelancer makes the final decision.
     * $data keys: decision (included|dismiss|extra), title, extra_cost, extra_days, freelancer_note.
     *
     * @throws \DomainException
     */
    public function decide(ChangeRequest $changeRequest, array $data, ?int $actorId = null): ChangeRequest
    {
        DB::transaction(function () use ($changeRequest, $data, $actorId) {
            $cr = ChangeRequest::with('project')->lockForUpdate()->findOrFail($changeRequest->id);

            if (in_array($cr->project->status, [ProjectStatus::Completed, ProjectStatus::Cancelled], true)) {
                throw new \DomainException('This project is closed.');
            }

            if ($cr->status !== ChangeRequestStatus::PendingReview) {
                throw new \DomainException('This request has already been decided.');
            }

            $note = $data['freelancer_note'] ?? null;

            switch ($data['decision'] ?? null) {
                case 'included':
                    $cr->update([
                        'status' => ChangeRequestStatus::ClosedIncluded,
                        'freelancer_note' => $note,
                        'decided_at' => now(),
                    ]);
                    $text = 'A client request was marked as already included.';
                    break;

                case 'dismiss':
                    $cr->update([
                        'status' => ChangeRequestStatus::Dismissed,
                        'freelancer_note' => $note,
                        'decided_at' => now(),
                    ]);
                    $text = 'A client request was dismissed.';
                    break;

                case 'extra':
                    if (empty($data['title']) || ! isset($data['extra_cost'])) {
                        throw new \DomainException('Extra work needs a title and a cost.');
                    }

                    $cr->update([
                        'status' => ChangeRequestStatus::AwaitingClient,
                        'title' => $data['title'],
                        'extra_cost' => $data['extra_cost'],
                        'extra_days' => $data['extra_days'] ?? null,
                        'freelancer_note' => $note,
                        'decided_at' => now(),
                    ]);
                    $text = "A client request was marked as extra work (\"{$data['title']}\") and sent to the client.";
                    break;

                default:
                    throw new \DomainException('Please choose a decision.');
            }

            ActivityLogger::log(
                $cr->project,
                'freelancer',
                $actorId,
                'change_request_decided',
                $text,
                ['change_request_id' => $cr->id]
            );
        });

        return $changeRequest->refresh();
    }

    /**
     * The client approves the extra work.
     * A new approved scope version is created, the old one is superseded,
     * and the project price and deadline are updated.
     *
     * @throws \DomainException
     */
    public function clientApprove(ChangeRequest $changeRequest, string $signedName, string $ip, ?string $note = null): void
    {
        DB::transaction(function () use ($changeRequest, $signedName, $ip, $note) {
            $cr = $this->lockAwaiting($changeRequest);
            $project = $cr->project;

            $current = $project->approvedVersion()->with('items')->first();

            if (! $current) {
                throw new \DomainException('There is no approved scope to add this work to.');
            }

            $new = ScopeVersion::create([
                'project_id' => $project->id,
                'version_number' => (int) ScopeVersion::where('project_id', $project->id)->max('version_number') + 1,
                'status' => ScopeVersionStatus::Approved,
                'change_request_id' => $cr->id,
                'submitted_at' => now(),
                'approved_at' => now(),
                'approved_by_name' => $signedName,
                'approved_by_ip' => $ip,
            ]);

            // Copy every item of the old version, then add the new extra work.
            foreach ($current->items as $item) {
                $new->items()->create($item->only(['type', 'title', 'description', 'position']));
            }

            $position = (int) ScopeItem::where('scope_version_id', $new->id)->max('position') + 1;

            $new->items()->create([
                'type' => ScopeItemType::Deliverable,
                'title' => $cr->title ?: 'Extra work',
                'description' => $cr->freelancer_note ?: Str::limit($cr->client_message, 500),
                'position' => $position,
            ]);

            $current->update(['status' => ScopeVersionStatus::Superseded]);

            // Update the price and the deadline.
            $changes = [];

            if ($cr->extra_cost !== null) {
                $changes['price'] = round((float) $project->price + (float) $cr->extra_cost, 2);
            }

            if ($cr->extra_days && $project->deadline) {
                $changes['deadline'] = $project->deadline->copy()->addDays($cr->extra_days);
            }

            if ($changes) {
                $project->update($changes);
            }

            $cr->update([
                'status' => ChangeRequestStatus::Approved,
                'client_signed_name' => $signedName,
                'client_note' => $note,
                'client_decided_at' => now(),
            ]);

            ActivityLogger::log(
                $project,
                'client',
                null,
                'change_request_approved',
                "The client approved the extra work \"{$cr->title}\". Scope version {$new->version_number} was created.",
                ['ip' => $ip, 'change_request_id' => $cr->id]
            );
        });
    }

    /**
     * The client rejects the extra work. The scope stays as it was.
     *
     * @throws \DomainException
     */
    public function clientReject(ChangeRequest $changeRequest, string $note, string $ip): void
    {
        DB::transaction(function () use ($changeRequest, $note, $ip) {
            $cr = $this->lockAwaiting($changeRequest);

            $cr->update([
                'status' => ChangeRequestStatus::Rejected,
                'client_note' => $note,
                'client_decided_at' => now(),
            ]);

            ActivityLogger::log(
                $cr->project,
                'client',
                null,
                'change_request_rejected',
                "The client rejected the extra work \"{$cr->title}\".",
                ['ip' => $ip, 'change_request_id' => $cr->id]
            );
        });
    }

    /**
     * Reload the request with a database lock, so a double click cannot decide it twice.
     *
     * @throws \DomainException
     */
    private function lockAwaiting(ChangeRequest $changeRequest): ChangeRequest
    {
        $locked = ChangeRequest::with('project')->lockForUpdate()->findOrFail($changeRequest->id);

        if (in_array($locked->project->status, [ProjectStatus::Completed, ProjectStatus::Cancelled], true)) {
            throw new \DomainException('This project is closed.');
        }

        if ($locked->status !== ChangeRequestStatus::AwaitingClient) {
            throw new \DomainException('This request has already been decided.');
        }

        return $locked;
    }
}
