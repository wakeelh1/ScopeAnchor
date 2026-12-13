<?php

use App\Enums\ProjectStatus;
use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ScopeItem;

it('needs at least one deliverable before the scope can be submitted', function () {
    $user = makeFreelancer();

    $project = Project::factory()->withDraftScope([
        ['type' => ScopeItemType::Exclusion, 'title' => 'Hosting'],
    ])->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('projects.scope.submit', $project))
        ->assertSessionHas('error');

    expect($project->scopeVersions()->first()->status)->toBe(ScopeVersionStatus::Draft);
});

it('submits a draft scope and locks it', function () {
    $user = makeFreelancer();
    $project = makeDraftProject($user);

    $this->actingAs($user)
        ->post(route('projects.scope.submit', $project))
        ->assertRedirect(route('projects.show', $project));

    expect($project->scopeVersions()->first()->status)->toBe(ScopeVersionStatus::PendingApproval)
        ->and($project->fresh()->status)->toBe(ProjectStatus::AwaitingApproval)
        ->and(ActivityLog::where('project_id', $project->id)->where('action', 'scope_submitted')->exists())->toBeTrue();
});

it('lets the freelancer add, change and remove items in a draft', function () {
    $user = makeFreelancer();
    $project = makeDraftProject($user);

    $this->actingAs($user);

    $this->post(route('projects.scope.items.store', $project), [
        'type' => 'deliverable',
        'title' => 'Blog page',
    ])->assertRedirect(route('projects.scope.edit', $project));

    $item = ScopeItem::where('title', 'Blog page')->first();
    expect($item)->not->toBeNull();

    $this->put(route('projects.scope.items.update', [$project, $item]), [
        'type' => 'note',
        'title' => 'Blog page (changed)',
    ]);
    expect($item->fresh()->title)->toBe('Blog page (changed)')
        ->and($item->fresh()->type)->toBe(ScopeItemType::Note);

    $this->delete(route('projects.scope.items.destroy', [$project, $item]));
    expect(ScopeItem::find($item->id))->toBeNull();
});

it('rejects an invalid item type', function () {
    $user = makeFreelancer();
    $project = makeDraftProject($user);

    $this->actingAs($user)
        ->post(route('projects.scope.items.store', $project), ['type' => 'banana', 'title' => 'X'])
        ->assertSessionHasErrors('type');
});

it('cannot edit a scope that is waiting for the client or already approved', function () {
    $user = makeFreelancer();

    foreach ([makePendingProject($user), makeApprovedProject($user)] as $project) {
        $before = ScopeItem::count();

        $this->actingAs($user)
            ->post(route('projects.scope.items.store', $project), ['type' => 'deliverable', 'title' => 'Sneaky item'])
            ->assertSessionHas('error');

        expect(ScopeItem::count())->toBe($before);

        $this->get(route('projects.scope.edit', $project))
            ->assertRedirect(route('projects.show', $project));
    }
});

it('cannot change an item of another project through the url', function () {
    $user = makeFreelancer();
    $mine = makeDraftProject($user);
    $other = makeDraftProject($user);
    $foreignItem = $other->scopeVersions()->first()->items()->first();

    $this->actingAs($user)
        ->put(route('projects.scope.items.update', [$mine, $foreignItem]), [
            'type' => 'deliverable',
            'title' => 'Changed',
        ])
        ->assertNotFound();

    expect($foreignItem->fresh()->title)->not->toBe('Changed');
});

it('lets the client approve with a valid link', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $this->post(route('client.scope.decide', $token), [
        'decision' => 'approve',
        'signed_name' => 'Sana Bakers',
        'confirm' => '1',
    ])->assertRedirect(route('client.scope', $token));

    $version = $project->scopeVersions()->first();

    expect($version->status)->toBe(ScopeVersionStatus::Approved)
        ->and($version->approved_by_name)->toBe('Sana Bakers')
        ->and($version->approved_at)->not->toBeNull()
        ->and($project->fresh()->status)->toBe(ProjectStatus::Active);
});

it('needs a name and the confirm box to approve', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $this->post(route('client.scope.decide', $token), ['decision' => 'approve'])
        ->assertSessionHasErrors(['signed_name', 'confirm']);

    expect($project->scopeVersions()->first()->status)->toBe(ScopeVersionStatus::PendingApproval);
});

it('sends the scope back to draft when the client asks for changes', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $this->post(route('client.scope.decide', $token), [
        'decision' => 'changes',
        'note' => 'Please add a gallery page.',
    ])->assertRedirect(route('client.scope', $token));

    $version = $project->scopeVersions()->first();

    expect($version->status)->toBe(ScopeVersionStatus::Draft)
        ->and($version->client_note)->toBe('Please add a gallery page.')
        ->and($project->fresh()->status)->toBe(ProjectStatus::Draft);
});

it('needs a note when the client asks for changes', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $this->post(route('client.scope.decide', $token), ['decision' => 'changes'])
        ->assertSessionHasErrors('note');
});

it('does not let the client decide the same scope twice', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $data = ['decision' => 'approve', 'signed_name' => 'Sana Bakers', 'confirm' => '1'];

    $this->post(route('client.scope.decide', $token), $data);
    $this->post(route('client.scope.decide', $token), $data)->assertSessionHas('error');

    expect($project->scopeVersions()->count())->toBe(1);
});

it('does not let the client use the scope route to reject extra work', function () {
    $project = makePendingProject(makeFreelancer());
    $token = makeClientToken($project);

    $this->post(route('client.scope.decide', $token), ['decision' => 'reject', 'note' => 'No'])
        ->assertSessionHas('error');

    expect($project->scopeVersions()->first()->status)->toBe(ScopeVersionStatus::PendingApproval);
});
