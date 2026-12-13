@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl font-semibold">Dashboard</h1>
        <a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-4 md:grid-cols-4">
        <div class="card">
            <p class="text-sm text-gray-500">Total projects</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['total_projects'] }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-gray-500">Active projects</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['active_projects'] }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-gray-500">Awaiting approval</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['awaiting_approval'] }}</p>
        </div>
        <div class="card">
            <p class="text-sm text-gray-500">Open change requests</p>
            <p class="mt-1 text-2xl font-semibold">{{ $stats['open_change_requests'] }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="card">
            <h2 class="mb-3 font-semibold">Needs your attention</h2>

            @forelse ($attentionRequests as $changeRequest)
                <a href="{{ route('projects.change-requests.show', [$changeRequest->project_id, $changeRequest]) }}"
                   class="flex items-start justify-between gap-3 rounded-md px-2 py-2 hover:bg-gray-50">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ \Illuminate\Support\Str::limit($changeRequest->client_message, 70) }}</p>
                        <p class="text-xs text-gray-500">{{ $changeRequest->project->title }}</p>
                    </div>
                    <x-status-badge :status="$changeRequest->status" />
                </a>
            @empty
                <p class="text-sm text-gray-500">Nothing needs your attention right now.</p>
            @endforelse
        </section>

        <section class="card">
            <h2 class="mb-3 font-semibold">Recent projects</h2>

            @forelse ($recentProjects as $project)
                <a href="{{ route('projects.show', $project) }}"
                   class="flex items-center justify-between gap-3 rounded-md px-2 py-2 hover:bg-gray-50">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ $project->title }}</p>
                        <p class="text-xs text-gray-500">{{ $project->client_name }}</p>
                    </div>
                    <x-status-badge :status="$project->status" />
                </a>
            @empty
                <p class="text-sm text-gray-500">No projects yet. Create your first one.</p>
            @endforelse
        </section>
    </div>

    <section class="card mt-6">
        <h2 class="mb-3 font-semibold">Recent activity</h2>

        @forelse ($recentActivity as $log)
            <div class="flex items-start justify-between gap-3 py-2 text-sm">
                <div class="min-w-0">
                    <p>{{ $log->description }}</p>
                    <p class="text-xs text-gray-500">{{ $log->project?->title }}</p>
                </div>
                <span class="shrink-0 text-xs text-gray-500">{{ $log->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No activity yet.</p>
        @endforelse
    </section>
@endsection
