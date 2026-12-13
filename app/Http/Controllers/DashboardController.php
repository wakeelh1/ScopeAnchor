<?php

namespace App\Http\Controllers;

use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\ChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Everything on this page is limited to the logged in freelancer's projects.
        $ownProject = fn ($query) => $query->where('user_id', $user->id);

        $openStatuses = [
            ChangeRequestStatus::PendingReview->value,
            ChangeRequestStatus::AwaitingClient->value,
        ];

        $stats = [
            'total_projects' => $user->projects()->count(),
            'active_projects' => $user->projects()
                ->where('status', ProjectStatus::Active->value)
                ->count(),
            'awaiting_approval' => $user->projects()
                ->where('status', ProjectStatus::AwaitingApproval->value)
                ->count(),
            'open_change_requests' => ChangeRequest::whereHas('project', $ownProject)
                ->whereIn('status', $openStatuses)
                ->count(),
        ];

        $recentProjects = $user->projects()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $attentionRequests = ChangeRequest::with('project:id,title')
            ->whereHas('project', $ownProject)
            ->whereIn('status', $openStatuses)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentActivity = ActivityLog::with('project:id,title')
            ->whereHas('project', $ownProject)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('dashboard', compact(
            'stats',
            'recentProjects',
            'attentionRequests',
            'recentActivity',
        ));
    }
}
