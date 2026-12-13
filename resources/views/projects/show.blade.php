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
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">Scope</h2>

            <div class="flex flex-wrap items-center gap-3">
                @if ($canEditScope)
                    <a href="{{ route('projects.scope.edit', $project) }}" class="btn btn-secondary btn-sm">Edit scope</a>
                @endif

                @if ($canSubmitScope)
                    <form method="POST" action="{{ route('projects.scope.submit', $project) }}"
                          data-confirm="Submit this scope for client approval? You will not be able to edit it after this.">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">Submit for approval</button>
                    </form>
                @endif
            </div>
        </div>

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
            @if ($project->openVersion->status === \App\Enums\ScopeVersionStatus::PendingApproval)
                <p class="mb-4 rounded-md bg-blue-50 px-3 py-2 text-sm text-blue-800">Waiting for the client to review this version.</p>
            @endif
            @include('projects._scope-summary', ['version' => $project->openVersion])
        @else
            <p class="text-sm text-gray-500">No scope yet.</p>
        @endif
    </section>

    <section class="card mb-6">
        <h2 class="mb-1 font-semibold">Client link</h2>
        <p class="mb-4 text-sm text-gray-500">The client opens this link to review the scope. No account is needed.</p>

        @if (session('new_client_link'))
            <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 p-4">
                <p class="mb-2 text-sm font-medium text-blue-900">Your new link</p>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input id="new-link-url" type="text" readonly class="input flex-1 bg-white"
                           value="{{ session('new_client_link')['url'] }}">
                    <button type="button" data-copy="#new-link-url" class="btn btn-primary">Copy</button>
                </div>
                <p class="mt-2 text-xs text-blue-800">
                    This link is shown only once. It works until {{ session('new_client_link')['expires_at'] }}.
                </p>
            </div>
        @endif

        @if (! $canShareLink)
            <p class="text-sm text-gray-500">Submit the scope for approval to create a client link.</p>
        @else
            <p class="mb-4 text-sm">
                @if ($activeLink)
                    <span class="font-medium">Active</span>
                    <span class="text-gray-500">
                        until {{ $activeLink->expires_at->format('d M Y, H:i') }}.
                        {{ $activeLink->last_used_at ? 'Last opened '.$activeLink->last_used_at->diffForHumans().'.' : 'Not opened yet.' }}
                    </span>
                @else
                    <span class="text-gray-500">No active link.</span>
                @endif
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('projects.client-link.store', $project) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Create new link</button>
                </form>

                @if ($project->client_email)
                    <form method="POST" action="{{ route('projects.client-link.email', $project) }}"
                          data-confirm="Create a new link and email it to {{ $project->client_email }}?" data-loading="Sending...">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Email link to client</button>
                    </form>
                @endif

                @if ($activeLink)
                    <form method="POST" action="{{ route('projects.client-link.revoke', $project) }}"
                          data-confirm="Revoke the active link? The client will no longer be able to open it.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Revoke link</button>
                    </form>
                @endif
            </div>

            <p class="mt-3 text-xs text-gray-500">Creating a new link makes the old one stop working.</p>
        @endif
    </section>

    <section class="card mb-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">Client requests</h2>

            @if ($canRequestChange)
                <a href="{{ route('projects.change-requests.create', $project) }}" class="btn btn-primary btn-sm">New client request</a>
            @endif
        </div>

        @forelse ($project->changeRequests as $changeRequest)
            <a href="{{ route('projects.change-requests.show', [$project, $changeRequest]) }}"
               class="block border-t border-gray-100 py-3 first:border-0 first:pt-0 hover:text-blue-600">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <p class="min-w-0 flex-1 truncate text-sm font-medium">
                        {{ \Illuminate\Support\Str::limit($changeRequest->client_message, 90) }}
                    </p>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($changeRequest->ai_status === 'ok')
                            <x-status-badge :status="$changeRequest->ai_verdict" />
                        @endif
                        <x-status-badge :status="$changeRequest->status" />
                    </div>
                </div>
                <p class="mt-1 text-xs text-gray-500">{{ $changeRequest->created_at->format('d M Y') }}</p>
            </a>
        @empty
            <p class="text-sm text-gray-500">
                {{ $canRequestChange ? 'No client requests yet.' : 'You can check client requests after the client approves the scope.' }}
            </p>
        @endforelse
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
