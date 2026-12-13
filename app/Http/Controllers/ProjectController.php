<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Services\ActivityLogger;
use App\Services\ScopeVersionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    private const CURRENCIES = ['PKR', 'USD'];

    public function index(Request $request): View
    {
        $filter = ProjectStatus::tryFrom((string) $request->query('status'));

        $projects = $request->user()->projects()
            ->withCount('changeRequests')
            ->when($filter, fn ($query) => $query->where('status', $filter->value))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'statusFilter' => $filter?->value,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('projects.create', ['currencies' => self::CURRENCIES]);
    }

    public function store(ProjectRequest $request, ScopeVersionService $versions): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $project = DB::transaction(function () use ($request, $versions) {
            $project = $request->user()->projects()->create(
                $request->validated() + ['status' => ProjectStatus::Draft]
            );

            // Every project starts with an empty draft scope (version 1).
            $versions->createDraft($project);

            ActivityLogger::log(
                $project,
                'freelancer',
                $request->user()->id,
                'project_created',
                'Project created.'
            );

            return $project;
        });

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created.');
    }

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'approvedVersion.items',
            'openVersion.items',
            'changeRequests',
            'activityLogs' => fn ($query) => $query->limit(20),
        ]);

        $open = $project->openVersion;

        $canEditScope = $open?->status === ScopeVersionStatus::Draft;
        $canSubmitScope = $canEditScope
            && $open->items->contains(fn ($item) => $item->type === ScopeItemType::Deliverable);

        return view('projects.show', [
            'project' => $project,
            'activeLink' => $project->activeClientLink(),
            'canEditScope' => $canEditScope,
            'canSubmitScope' => $canSubmitScope,
            'canShareLink' => $project->approvedVersion !== null
                || $open?->status === ScopeVersionStatus::PendingApproval,
            'canRequestChange' => $project->approvedVersion !== null,
        ]);
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('projects.edit', [
            'project' => $project,
            'currencies' => self::CURRENCIES,
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->update($request->validated());

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'project_updated',
            'Project details updated.'
        );

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project updated.');
    }

    public function updateStatus(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                ProjectStatus::Completed->value,
                ProjectStatus::Cancelled->value,
            ])],
        ]);

        $new = ProjectStatus::from($data['status']);

        // Completed only from Active. Cancelled from any unfinished state.
        $allowedFrom = $new === ProjectStatus::Completed
            ? [ProjectStatus::Active]
            : [ProjectStatus::Draft, ProjectStatus::AwaitingApproval, ProjectStatus::Active];

        if (! in_array($project->status, $allowedFrom, true)) {
            return back()->with('error', 'This project cannot be moved to that status right now.');
        }

        $project->update(['status' => $new]);

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'status_changed',
            "Project marked as {$new->label()}."
        );

        return back()->with('success', "Project marked as {$new->label()}.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Project deleted.');
    }
}
