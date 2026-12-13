<?php

namespace App\Http\Controllers;

use App\Enums\ScopeVersionStatus;
use App\Mail\ClientLinkMail;
use App\Models\Project;
use App\Services\ActivityLogger;
use App\Services\ClientLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class ClientLinkController extends Controller
{
    /** Create a new link and show it once. */
    public function store(Request $request, Project $project, ClientLinkService $links): RedirectResponse
    {
        Gate::authorize('update', $project);

        if (! $this->canShare($project)) {
            return back()->with('error', 'Submit the scope for approval before creating a client link.');
        }

        $result = $links->generate($project);

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'client_link_created',
            'A new client link was created.'
        );

        return back()
            ->with('success', 'Client link created. Copy it now, it is shown only once.')
            ->with('new_client_link', $this->linkData($result));
    }

    /** Create a new link and email it to the client. */
    public function email(Request $request, Project $project, ClientLinkService $links): RedirectResponse
    {
        Gate::authorize('update', $project);

        if (! $project->client_email) {
            return back()->with('error', 'Add the client email to the project first.');
        }

        if (! $this->canShare($project)) {
            return back()->with('error', 'Submit the scope for approval before creating a client link.');
        }

        $result = $links->generate($project);

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'client_link_created',
            'A new client link was created.'
        );

        try {
            Mail::to($project->client_email)->send(new ClientLinkMail(
                $project,
                $result['url'],
                $request->user()->name,
                $result['link']->expires_at->format('d M Y'),
            ));
        } catch (\Throwable $e) {
            report($e);

            // The link exists already, so show it and let the freelancer copy it.
            return back()
                ->with('error', 'The email could not be sent. Copy the link below and send it yourself.')
                ->with('new_client_link', $this->linkData($result));
        }

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'client_link_emailed',
            "The client link was emailed to {$project->client_email}."
        );

        return back()->with('success', "Link emailed to {$project->client_email}.");
    }

    public function revoke(Request $request, Project $project, ClientLinkService $links): RedirectResponse
    {
        Gate::authorize('update', $project);

        if ($links->revokeActive($project) === 0) {
            return back()->with('error', 'There is no active link to revoke.');
        }

        ActivityLogger::log(
            $project,
            'freelancer',
            $request->user()->id,
            'client_link_revoked',
            'The client link was revoked.'
        );

        return back()->with('success', 'Client link revoked.');
    }

    /** A link only makes sense when there is something for the client to open. */
    private function canShare(Project $project): bool
    {
        return $project->scopeVersions()
            ->whereIn('status', [
                ScopeVersionStatus::PendingApproval->value,
                ScopeVersionStatus::Approved->value,
            ])
            ->exists();
    }

    private function linkData(array $result): array
    {
        return [
            'url' => $result['url'],
            'expires_at' => $result['link']->expires_at->format('d M Y, H:i'),
        ];
    }
}
