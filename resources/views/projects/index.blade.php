@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Projects</h1>
        <a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a>
    </div>

    <form method="GET" action="{{ route('projects.index') }}" class="mb-5 flex flex-wrap items-center gap-3">
        <select name="status" class="input !w-auto" aria-label="Filter by status">
            <option value="">All statuses</option>
            @foreach (\App\Enums\ProjectStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        @if ($statusFilter)
            <a href="{{ route('projects.index') }}" class="link text-sm">Clear</a>
        @endif
    </form>

    @forelse ($projects as $project)
        <a href="{{ route('projects.show', $project) }}"
           class="card mb-3 block transition hover:border-blue-300">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate font-medium">{{ $project->title }}</p>
                    <p class="text-sm text-gray-500">{{ $project->client_name }}</p>
                </div>
                <x-status-badge :status="$project->status" />
            </div>

            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-sm text-gray-600">
                <span>{{ $project->currency }} {{ number_format($project->price, 2) }}</span>
                <span>{{ $project->deadline ? 'Due '.$project->deadline->format('d M Y') : 'No deadline' }}</span>
                <span>{{ $project->change_requests_count }} {{ \Illuminate\Support\Str::plural('change request', $project->change_requests_count) }}</span>
            </div>
        </a>
    @empty
        <div class="card py-10 text-center">
            <p class="font-medium">
                {{ $statusFilter ? 'No projects with this status.' : 'No projects yet.' }}
            </p>
            @unless ($statusFilter)
                <p class="mb-5 mt-1 text-sm text-gray-500">Create your first project to start writing its scope.</p>
                <a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a>
            @endunless
        </div>
    @endforelse

    <div class="mt-4">
        {{ $projects->links() }}
    </div>
@endsection
