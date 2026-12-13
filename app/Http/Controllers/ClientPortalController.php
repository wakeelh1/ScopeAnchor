<?php

namespace App\Http\Controllers;

use App\Enums\ChangeRequestStatus;
use App\Enums\ScopeVersionStatus;
use App\Http\Requests\ClientApprovalRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ScopeVersion;
use App\Services\ChangeRequestService;
use App\Services\ScopeVersionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClientPortalController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $project = $this->project($request);

        return view('client.scope', [
            'token' => $token,
            'project' => $project,
            'pendingVersion' => ScopeVersion::with('items')
                ->where('project_id', $project->id)
                ->where('status', ScopeVersionStatus::PendingApproval->value)
                ->first(),
            'approvedVersion' => $project->approvedVersion()->with('items')->first(),
            'awaitingChangeRequests' => $project->changeRequests()
                ->where('status', ChangeRequestStatus::AwaitingClient->value)
                ->get(),
        ]);
    }

    public function decideScope(ClientApprovalRequest $request, string $token, ScopeVersionService $versions): RedirectResponse
    {
        $project = $this->project($request);
        $data = $request->validated();

        $version = ScopeVersion::where('project_id', $project->id)
            ->where('status', ScopeVersionStatus::PendingApproval->value)
            ->first();

        if (! $version) {
            return back()->with('error', 'There is no scope waiting for your decision.');
        }

        try {
            if ($data['decision'] === 'approve') {
                $versions->clientApprove($version, $data['signed_name'], (string) $request->ip());
                $message = 'Thank you. The scope is approved.';
            } elseif ($data['decision'] === 'changes') {
                $versions->clientRequestChanges($version, $data['note'], (string) $request->ip());
                $message = 'Your note was sent. The freelancer will update the scope.';
            } else {
                return back()->with('error', 'That option is not available here.');
            }
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('client.scope', $token)->with('success', $message);
    }

    public function showChangeRequest(Request $request, string $token, ChangeRequest $changeRequest): View
    {
        $project = $this->project($request);

        $this->ensureVisible($project, $changeRequest);

        return view('client.change-request', [
            'token' => $token,
            'project' => $project,
            'changeRequest' => $changeRequest,
        ]);
    }

    public function decideChangeRequest(
        ClientApprovalRequest $request,
        string $token,
        ChangeRequest $changeRequest,
        ChangeRequestService $changes,
    ): RedirectResponse {
        $project = $this->project($request);

        $this->ensureVisible($project, $changeRequest);

        $data = $request->validated();

        try {
            if ($data['decision'] === 'approve') {
                $changes->clientApprove(
                    $changeRequest,
                    $data['signed_name'],
                    (string) $request->ip(),
                    $data['note'] ?? null,
                );
                $message = 'Thank you. The extra work is approved and the scope was updated.';
            } elseif ($data['decision'] === 'reject') {
                $changes->clientReject($changeRequest, $data['note'], (string) $request->ip());
                $message = 'You rejected this request. The scope stays as it was.';
            } else {
                return back()->with('error', 'That option is not available here.');
            }
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('client.scope', $token)->with('success', $message);
    }

    private function project(Request $request): Project
    {
        return $request->attributes->get('clientProject');
    }

    /**
     * A link may only open change requests of its own project, and only the
     * ones that were sent to the client.
     */
    private function ensureVisible(Project $project, ChangeRequest $changeRequest): void
    {
        abort_unless($changeRequest->project_id === $project->id, 404);

        abort_unless(in_array($changeRequest->status, [
            ChangeRequestStatus::AwaitingClient,
            ChangeRequestStatus::Approved,
            ChangeRequestStatus::Rejected,
        ], true), 404);
    }
}
