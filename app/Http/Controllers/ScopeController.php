<?php

namespace App\Http\Controllers;

use App\Enums\ScopeItemType;
use App\Enums\ScopeVersionStatus;
use App\Http\Requests\ScopeItemRequest;
use App\Models\Project;
use App\Models\ScopeItem;
use App\Models\ScopeVersion;
use App\Services\ScopeVersionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ScopeController extends Controller
{
    public function edit(Project $project): View|RedirectResponse
    {
        Gate::authorize('update', $project);

        $version = $this->draftVersion($project);

        if (! $version) {
            return redirect()->route('projects.show', $project)
                ->with('error', 'This scope is locked. Only a draft can be edited.');
        }

        $version->load('items');

        return view('scope.edit', [
            'project' => $project,
            'version' => $version,
            'types' => ScopeItemType::cases(),
        ]);
    }

    public function storeItem(ScopeItemRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $version = $this->draftVersion($project);

        if (! $version) {
            return $this->locked($project);
        }

        $position = (int) ScopeItem::where('scope_version_id', $version->id)->max('position') + 1;

        $version->items()->create($request->validated() + ['position' => $position]);

        return redirect()->route('projects.scope.edit', $project)
            ->with('success', 'Item added.');
    }

    public function updateItem(ScopeItemRequest $request, Project $project, ScopeItem $item): RedirectResponse
    {
        Gate::authorize('update', $project);

        $version = $this->draftVersion($project);

        if (! $version) {
            return $this->locked($project);
        }

        abort_unless($item->scope_version_id === $version->id, 404);

        $item->update($request->validated());

        return redirect()->route('projects.scope.edit', $project)
            ->with('success', 'Item updated.');
    }

    public function destroyItem(Project $project, ScopeItem $item): RedirectResponse
    {
        Gate::authorize('update', $project);

        $version = $this->draftVersion($project);

        if (! $version) {
            return $this->locked($project);
        }

        abort_unless($item->scope_version_id === $version->id, 404);

        $item->delete();

        return redirect()->route('projects.scope.edit', $project)
            ->with('success', 'Item removed.');
    }

    public function submit(Request $request, Project $project, ScopeVersionService $versions): RedirectResponse
    {
        Gate::authorize('update', $project);

        $version = $this->draftVersion($project);

        if (! $version) {
            return $this->locked($project);
        }

        try {
            $versions->submitForApproval($version, $request->user()->id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('projects.show', $project)
            ->with('success', 'Scope submitted. Create a client link so the client can review it.');
    }

    /** The version that can still be edited, or null. */
    private function draftVersion(Project $project): ?ScopeVersion
    {
        $version = $project->openVersion;

        return $version && $version->status === ScopeVersionStatus::Draft ? $version : null;
    }

    private function locked(Project $project): RedirectResponse
    {
        return redirect()->route('projects.show', $project)
            ->with('error', 'This scope is locked. Only a draft can be edited.');
    }
}
