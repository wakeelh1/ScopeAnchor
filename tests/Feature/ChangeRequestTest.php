<?php

use App\Enums\AiVerdict;
use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectStatus;
use App\Enums\ScopeVersionStatus;
use App\Models\ChangeRequest;
use App\Services\ScopeCheckService;

/** Replace the real AI with a fixed answer. A test must never call the real AI. */
function fakeAi(array $result): void
{
    test()->mock(ScopeCheckService::class, function ($mock) use ($result) {
        $mock->shouldReceive('check')->andReturn($result);
    });
}

function aiAnswer(AiVerdict $verdict, string $reason = 'Test reason.', ?int $itemId = null, string $status = 'ok'): array
{
    return [
        'verdict' => $verdict,
        'reason' => $reason,
        'matched_item_id' => $itemId,
        'status' => $status,
    ];
}

it('saves the AI suggestion when a request is created', function () {
    fakeAi(aiAnswer(AiVerdict::Extra, 'A blog is not in the scope.'));

    $user = makeFreelancer();
    $project = makeApprovedProject($user);

    $this->actingAs($user)->post(route('projects.change-requests.store', $project), [
        'client_message' => 'Please add a blog section to the website.',
    ])->assertRedirect();

    $changeRequest = ChangeRequest::first();

    expect($changeRequest->ai_verdict)->toBe(AiVerdict::Extra)
        ->and($changeRequest->ai_reason)->toBe('A blog is not in the scope.')
        ->and($changeRequest->ai_status)->toBe('ok')
        ->and($changeRequest->status)->toBe(ChangeRequestStatus::PendingReview)
        ->and($changeRequest->scope_version_id)->toEqual($project->approvedVersion->id);
});

it('still saves the request when the AI is not available', function () {
    fakeAi(aiAnswer(AiVerdict::Unclear, ScopeCheckService::FAILED_REASON, null, 'failed'));

    $user = makeFreelancer();
    $project = makeApprovedProject($user);

    $this->actingAs($user)->post(route('projects.change-requests.store', $project), [
        'client_message' => 'Please add a blog section to the website.',
    ])->assertRedirect();

    $changeRequest = ChangeRequest::first();

    expect($changeRequest->ai_status)->toBe('failed')
        ->and($changeRequest->ai_verdict)->toBe(AiVerdict::Unclear)
        ->and($changeRequest->status)->toBe(ChangeRequestStatus::PendingReview);
});

it('does not accept a request before the scope is approved', function () {
    $user = makeFreelancer();
    $project = makePendingProject($user);

    $this->actingAs($user)->post(route('projects.change-requests.store', $project), [
        'client_message' => 'Please add a blog section to the website.',
    ])->assertSessionHas('error');

    expect(ChangeRequest::count())->toBe(0);
});

it('validates the length of the client message', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user);

    $this->actingAs($user)
        ->post(route('projects.change-requests.store', $project), ['client_message' => 'short'])
        ->assertSessionHasErrors('client_message');

    $this->actingAs($user)
        ->post(route('projects.change-requests.store', $project), ['client_message' => str_repeat('a', 2001)])
        ->assertSessionHasErrors('client_message');

    expect(ChangeRequest::count())->toBe(0);
});

it('runs the AI check again on a request that is still waiting', function () {
    fakeAi(aiAnswer(AiVerdict::Included, 'It is in the scope.'));

    $user = makeFreelancer();
    $project = makeApprovedProject($user);
    $changeRequest = makePendingRequest($project, ['ai_verdict' => AiVerdict::Unclear]);

    $this->actingAs($user)
        ->post(route('projects.change-requests.recheck', [$project, $changeRequest]))
        ->assertSessionHas('success');

    expect($changeRequest->fresh()->ai_verdict)->toBe(AiVerdict::Included);
});

it('needs a title and a cost for extra work', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user);
    $changeRequest = makePendingRequest($project);

    $this->actingAs($user)
        ->post(route('projects.change-requests.decide', [$project, $changeRequest]), ['decision' => 'extra'])
        ->assertSessionHasErrors(['title', 'extra_cost']);

    expect($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::PendingReview);

    $this->actingAs($user)
        ->post(route('projects.change-requests.decide', [$project, $changeRequest]), [
            'decision' => 'extra',
            'title' => 'Blog section',
            'extra_cost' => 5000,
            'extra_days' => 7,
        ])
        ->assertRedirect();

    $fresh = $changeRequest->fresh();

    expect($fresh->status)->toBe(ChangeRequestStatus::AwaitingClient)
        ->and($fresh->title)->toBe('Blog section')
        ->and((float) $fresh->extra_cost)->toBe(5000.0)
        ->and($fresh->extra_days)->toBe(7);
});

it('closes a request as included or dismissed', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user);
    $included = makePendingRequest($project);
    $dismissed = makePendingRequest($project);

    $this->actingAs($user);

    $this->post(route('projects.change-requests.decide', [$project, $included]), ['decision' => 'included']);
    $this->post(route('projects.change-requests.decide', [$project, $dismissed]), ['decision' => 'dismiss']);

    expect($included->fresh()->status)->toBe(ChangeRequestStatus::ClosedIncluded)
        ->and($dismissed->fresh()->status)->toBe(ChangeRequestStatus::Dismissed);
});

it('cannot decide the same request twice', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user);
    $changeRequest = makePendingRequest($project);

    $this->actingAs($user);

    $this->post(route('projects.change-requests.decide', [$project, $changeRequest]), ['decision' => 'dismiss']);
    $this->post(route('projects.change-requests.decide', [$project, $changeRequest]), ['decision' => 'included'])
        ->assertSessionHas('error');

    expect($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::Dismissed);
});

it('keeps change requests private to their owner and their own project', function () {
    $owner = makeFreelancer();
    $stranger = makeFreelancer();
    $project = makeApprovedProject($owner);
    $other = makeApprovedProject($owner);
    $changeRequest = makePendingRequest($project);

    $this->actingAs($stranger)
        ->get(route('projects.change-requests.show', [$project, $changeRequest]))
        ->assertForbidden();

    // Right owner, wrong project in the url.
    $this->actingAs($owner)
        ->get(route('projects.change-requests.show', [$other, $changeRequest]))
        ->assertNotFound();
});

it('creates version 2 when the client approves extra work', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user, [
        'price' => 100000,
        'deadline' => now()->addDays(10)->toDateString(),
    ]);
    $itemsBefore = $project->approvedVersion->items()->count();
    $changeRequest = makeAwaitingRequest($project);
    $token = makeClientToken($project);

    $this->post(route('client.change-request.decide', [$token, $changeRequest]), [
        'decision' => 'approve',
        'signed_name' => 'Sana Bakers',
        'confirm' => '1',
    ])->assertRedirect(route('client.scope', $token));

    $versions = $project->scopeVersions()->get();
    $project->refresh();

    expect($versions)->toHaveCount(2)
        ->and($versions[0]->status)->toBe(ScopeVersionStatus::Superseded)
        ->and($versions[1]->status)->toBe(ScopeVersionStatus::Approved)
        ->and($versions[1]->version_number)->toBe(2)
        ->and($versions[1]->change_request_id)->toEqual($changeRequest->id)
        ->and($versions[1]->items()->count())->toBe($itemsBefore + 1)
        ->and($versions[1]->items()->where('title', 'Blog section')->exists())->toBeTrue()
        ->and((float) $project->price)->toBe(105000.0)
        ->and($project->deadline->toDateString())->toBe(now()->addDays(17)->toDateString())
        ->and($project->status)->toBe(ProjectStatus::Active)
        ->and($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::Approved)
        ->and($changeRequest->fresh()->client_signed_name)->toBe('Sana Bakers');
});

it('keeps the scope as it was when the client rejects extra work', function () {
    $user = makeFreelancer();
    $project = makeApprovedProject($user, ['price' => 100000]);
    $changeRequest = makeAwaitingRequest($project);
    $token = makeClientToken($project);

    $this->post(route('client.change-request.decide', [$token, $changeRequest]), [
        'decision' => 'reject',
        'note' => 'Too expensive for us.',
    ])->assertRedirect(route('client.scope', $token));

    expect($project->scopeVersions()->count())->toBe(1)
        ->and($project->scopeVersions()->first()->status)->toBe(ScopeVersionStatus::Approved)
        ->and((float) $project->fresh()->price)->toBe(100000.0)
        ->and($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::Rejected)
        ->and($changeRequest->fresh()->client_note)->toBe('Too expensive for us.');
});

it('needs a name and a confirmation to approve extra work', function () {
    $project = makeApprovedProject(makeFreelancer());
    $changeRequest = makeAwaitingRequest($project);
    $token = makeClientToken($project);

    $this->post(route('client.change-request.decide', [$token, $changeRequest]), ['decision' => 'approve'])
        ->assertSessionHasErrors(['signed_name', 'confirm']);

    expect($changeRequest->fresh()->status)->toBe(ChangeRequestStatus::AwaitingClient);
});

it('does not let the client approve the same extra work twice', function () {
    $project = makeApprovedProject(makeFreelancer(), ['price' => 100000]);
    $changeRequest = makeAwaitingRequest($project);
    $token = makeClientToken($project);

    $data = ['decision' => 'approve', 'signed_name' => 'Sana Bakers', 'confirm' => '1'];

    $this->post(route('client.change-request.decide', [$token, $changeRequest]), $data);
    $this->post(route('client.change-request.decide', [$token, $changeRequest]), $data)
        ->assertSessionHas('error');

    expect($project->scopeVersions()->count())->toBe(2)
        ->and((float) $project->fresh()->price)->toBe(105000.0);
});

it('shows the client only the requests that were sent to them', function () {
    $project = makeApprovedProject(makeFreelancer());
    $awaiting = makeAwaitingRequest($project, ['title' => 'Blog section']);
    $pending = makePendingRequest($project);
    $token = makeClientToken($project);

    $this->get(route('client.scope', $token))
        ->assertOk()
        ->assertSee('Blog section');

    $this->get(route('client.change-request', [$token, $awaiting]))->assertOk();
    $this->get(route('client.change-request', [$token, $pending]))->assertNotFound();
});

it('does not let a link open the change request of another project', function () {
    $user = makeFreelancer();
    $projectA = makeApprovedProject($user);
    $projectB = makeApprovedProject($user);
    $requestB = makeAwaitingRequest($projectB);
    $tokenA = makeClientToken($projectA);

    $this->get(route('client.change-request', [$tokenA, $requestB]))->assertNotFound();

    $this->post(route('client.change-request.decide', [$tokenA, $requestB]), [
        'decision' => 'approve',
        'signed_name' => 'Hacker',
        'confirm' => '1',
    ])->assertNotFound();

    expect($requestB->fresh()->status)->toBe(ChangeRequestStatus::AwaitingClient);
});
