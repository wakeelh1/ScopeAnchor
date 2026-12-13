@extends('layouts.app')

@section('title', $project->title)

@section('content')
    <a href="{{ route('projects.index') }}" class="link text-sm">&larr; All projects</a>

    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold">{{ $project->title }}</h1>
            <p class="mt-1 text-sm text-gray-500">for {{ $project->client_name }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-status-badge :status="$project->status" />
            <a href="{{ route('projects.edit', $project) }}" class="btn btn-secondary btn-sm">Edit</a>

            @if ($project->status === \App\Enums\ProjectStatus::Active)
                <form method="POST" action="{{ route('projects.status.update', $project) }}"
                      data-confirm="Mark this project as completed?">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-primary btn-sm">Mark completed</button>
                </form>
            @endif

            @if (in_array($project->status, [\App\Enums\ProjectStatus::Draft, \App\Enums\ProjectStatus::AwaitingApproval, \App\Enums\ProjectStatus::Active], true))
                <form method="POST" action="{{ route('projects.status.update', $project) }}"
                      data-confirm="Cancel this project?">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="btn btn-secondary btn-sm">Cancel project</button>
                </form>
            @endif
        </div>
    </div>

    <section class="card mb-6">
        <dl class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="text-xs text-gray-500">Price</dt>
                <dd class="mt-0.5 font-medium">{{ $project->currency }} {{ number_format($project->price, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Deadline</dt>
                <dd class="mt-0.5 font-medium">{{ $project->deadline ? $project->deadline->format('d M Y') : 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Client email</dt>
                <dd class="mt-0.5 truncate font-medium">{{ $project->client_email ?: 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Created</dt>
                <dd class="mt-0.5 font-medium">{{ $project->created_at->format('d M Y') }}</dd>
            </div>
        </dl>

        @if ($project->description)
            <p class="mt-5 border-t border-gray-100 pt-4 text-sm text-gray-600">{{ $project->description }}</p>
        @endif
    </section>

    <section class="card mb-6">
        <h2 class="mb-4 font-semibold">Scope</h2>

        @if ($project->approvedVersion)
            <p class="mb-4 text-sm text-gray-500">
                Version {{ $project->approvedVersion->version_number }} approved
                @if ($project->approvedVersion->approved_at)
                    on {{ $project->approvedVersion->approved_at->format('d M Y') }}
                @endif
                @if ($project->approvedVersion->approved_by_name)
                    by {{ $project->approvedVersion->approved_by_name }}
                @endif
            </p>
            @include('projects._scope-summary', ['version' => $project->approvedVersion])
        @elseif ($project->openVersion)
            <p class="mb-4 text-sm text-gray-500">
                Version {{ $project->openVersion->version_number }}
                <x-status-badge :status="$project->openVersion->status" class="ml-1" />
            </p>
            @include('projects._scope-summary', ['version' => $project->openVersion])
        @else
            <p class="text-sm text-gray-500">No scope yet.</p>
        @endif
    </section>

    <section class="card mb-6">
        <h2 class="mb-4 font-semibold">Activity</h2>

        @forelse ($project->activityLogs as $log)
            <div class="flex items-start justify-between gap-4 py-2 text-sm">
                <p>{{ $log->description }}</p>
                <span class="shrink-0 text-xs text-gray-500">{{ $log->created_at->format('d M Y, H:i') }}</span>
            </div>
        @empty
            <p class="text-sm text-gray-500">No activity yet.</p>
        @endforelse
    </section>

    <section class="card flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-semibold">Delete project</h2>
            <p class="text-sm text-gray-500">This removes the project, its scope and its history. It cannot be undone.</p>
        </div>
        <form method="POST" action="{{ route('projects.destroy', $project) }}"
              data-confirm="Delete this project permanently?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">Delete project</button>
        </form>
    </section>
@endsection
