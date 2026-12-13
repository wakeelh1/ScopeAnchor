<?php

use App\Enums\ChangeRequestStatus;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ClientLinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| Every test gets a fresh database and the Laravel application.
*/
pest()->extend(Tests\TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

/*
| Small helpers used by many tests.
*/

function makeFreelancer(array $attributes = []): User
{
    return User::factory()->create($attributes);
}

function makeApprovedProject(User $user, array $attributes = []): Project
{
    return Project::factory()->withApprovedScope()->create(['user_id' => $user->id] + $attributes);
}

function makePendingProject(User $user, array $attributes = []): Project
{
    return Project::factory()->awaitingApproval()->create(['user_id' => $user->id] + $attributes);
}

function makeDraftProject(User $user, array $attributes = []): Project
{
    return Project::factory()->withDraftScope()->create(['user_id' => $user->id] + $attributes);
}

/** Create a client link and return the raw token (the part that is in the URL). */
function makeClientToken(Project $project): string
{
    return app(ClientLinkService::class)->generate($project)['token'];
}

/** A change request that the freelancer already marked as extra work. */
function makeAwaitingRequest(Project $project, array $attributes = []): ChangeRequest
{
    return $project->changeRequests()->create($attributes + [
        'scope_version_id' => $project->approvedVersion->id,
        'client_message' => 'Please add a blog section to the website.',
        'status' => ChangeRequestStatus::AwaitingClient,
        'title' => 'Blog section',
        'extra_cost' => 5000,
        'extra_days' => 7,
        'ai_status' => 'ok',
    ]);
}

/** A change request that still waits for the freelancer. */
function makePendingRequest(Project $project, array $attributes = []): ChangeRequest
{
    return $project->changeRequests()->create($attributes + [
        'scope_version_id' => $project->approvedVersion->id,
        'client_message' => 'Please add a blog section to the website.',
        'status' => ChangeRequestStatus::PendingReview,
        'ai_status' => 'ok',
    ]);
}
