<?php

use App\Enums\ProjectStatus;
use App\Enums\ScopeVersionStatus;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\User;

it('sends guests to the login page', function () {
    $this->get(route('projects.index'))->assertRedirect(route('login'));
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows a freelancer only their own projects', function () {
    $ali = makeFreelancer();
    $sara = makeFreelancer();

    Project::factory()->create(['user_id' => $ali->id, 'title' => 'Alpha Project']);
    Project::factory()->create(['user_id' => $sara->id, 'title' => 'Beta Project']);

    $this->actingAs($ali)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Alpha Project')
        ->assertDontSee('Beta Project');
});

it('forbids opening, changing or deleting another freelancer\'s project', function () {
    $ali = makeFreelancer();
    $sara = makeFreelancer();
    $project = makeDraftProject($sara);

    $this->actingAs($ali);

    $this->get(route('projects.show', $project))->assertForbidden();
    $this->get(route('projects.edit', $project))->assertForbidden();
    $this->put(route('projects.update', $project), [
        'title' => 'Hacked',
        'client_name' => 'X',
        'price' => 1,
        'currency' => 'PKR',
    ])->assertForbidden();
    $this->patch(route('projects.status.update', $project), ['status' => 'cancelled'])->assertForbidden();
    $this->get(route('projects.scope.edit', $project))->assertForbidden();
    $this->post(route('projects.client-link.store', $project))->assertForbidden();
    $this->delete(route('projects.destroy', $project))->assertForbidden();

    expect(Project::find($project->id))->not->toBeNull();
});

it('does not let an admin open the freelancer area', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('projects.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
});

it('does not let a freelancer open the admin area', function () {
    $this->actingAs(makeFreelancer())
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

it('validates the required fields when creating a project', function () {
    $this->actingAs(makeFreelancer())
        ->post(route('projects.store'), [])
        ->assertSessionHasErrors(['title', 'client_name', 'price', 'currency']);

    expect(Project::count())->toBe(0);
});

it('creates a project with an empty draft scope and a log entry', function () {
    $user = makeFreelancer();

    $this->actingAs($user)->post(route('projects.store'), [
        'title' => 'Bakery Website',
        'client_name' => 'Sana Bakers',
        'client_email' => 'sana@example.com',
        'price' => 150000,
        'currency' => 'PKR',
    ])->assertRedirect();

    $project = Project::first();

    expect($project->user_id)->toEqual($user->id)
        ->and($project->status)->toBe(ProjectStatus::Draft)
        ->and($project->scopeVersions)->toHaveCount(1)
        ->and($project->scopeVersions->first()->status)->toBe(ScopeVersionStatus::Draft)
        ->and(ActivityLog::where('project_id', $project->id)->where('action', 'project_created')->exists())->toBeTrue();
});

it('marks an active project as completed but not a draft one', function () {
    $user = makeFreelancer();
    $active = makeApprovedProject($user);
    $draft = makeDraftProject($user);

    $this->actingAs($user);

    $this->patch(route('projects.status.update', $active), ['status' => 'completed']);
    expect($active->fresh()->status)->toBe(ProjectStatus::Completed);

    $this->patch(route('projects.status.update', $draft), ['status' => 'completed'])
        ->assertSessionHas('error');
    expect($draft->fresh()->status)->toBe(ProjectStatus::Draft);
});

it('deletes an own project', function () {
    $user = makeFreelancer();
    $project = makeDraftProject($user);

    $this->actingAs($user)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'));

    expect(Project::find($project->id))->toBeNull();
});
