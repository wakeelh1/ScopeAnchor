<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeDecisionRequest;
use App\Http\Requests\ChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Services\ChangeRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChangeRequestController extends Controller
{
    public function create(Project $project): View|RedirectResponse
    {
        Gate::authorize('update', $project);

        $project->load('approvedVersion.items');

        if (! $project->approvedVersion) {
            return redirect()->route('projects.show', $project)
                ->with('error', 'The client must approve the scope before you can check requests.');
        }

        return view('change-requests.create', ['project' => $project]);
    }

    public function store(ChangeRequestRequest $request, Project $project, ChangeRequestService $service): RedirectResponse
    {
        Gate::authorize('update', $project);

        try {
            $changeRequest = $service->createFromMessage(
                $project,
                $request->validated('client_message'),
                $request->user()->id,
            );
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('projects.change-requests.show', [$project, $changeRequest])
            ->with('success', 'Request saved. Read the AI suggestion, then make your decision.');
    }

    public function show(Project $project, ChangeRequest $changeRequest): View
    {
        Gate::authorize('view', $project);
        $this->ensureBelongs($project, $changeRequest);

        $changeRequest->load('matchedItem');

        return view('change-requests.show', [
            'project' => $project,
            'changeRequest' => $changeRequest,
        ]);
    }

    public function decide(ChangeDecisionRequest $request, Project $project, ChangeRequest $changeRequest, ChangeRequestService $service): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->ensureBelongs($project, $changeRequest);

        $data = $request->validated();

        try {
            $service->decide($changeRequest, $data, $request->user()->id);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = match ($data['decision']) {
            'included' => 'Marked as already included. Nothing to charge.',
            'dismiss' => 'Request dismissed.',
            default => $project->activeClientLink()
                ? 'Sent to the client. They can see it through the link you shared.'
                : 'Saved as extra work. Create or email a client link so the client can answer it.',
        };

        return redirect()->route('projects.change-requests.show', [$project, $changeRequest])
            ->with('success', $message);
    }

    public function recheck(Request $request, Project $project, ChangeRequest $changeRequest, ChangeRequestService $service): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->ensureBelongs($project, $changeRequest);

        try {
            $service->recheck($changeRequest, $request->user()->id);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'The AI check was run again.');
    }

    /** A request can only be opened through its own project. */
    private function ensureBelongs(Project $project, ChangeRequest $changeRequest): void
    {
        abort_unless($changeRequest->project_id === $project->id, 404);
    }
}
