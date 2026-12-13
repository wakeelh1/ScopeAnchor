@extends('layouts.client')

@section('title', $project->title)

@section('content')
    @php
        $closed = in_array($project->status, [\App\Enums\ProjectStatus::Completed, \App\Enums\ProjectStatus::Cancelled], true);
    @endphp

    <div class="mb-6">
        <h1 class="text-xl font-semibold">{{ $project->title }}</h1>
        <p class="mt-1 text-sm text-gray-500">Shared with you by {{ $project->user->name }}</p>
    </div>

    <section class="card mb-6">
        <dl class="grid gap-5 sm:grid-cols-3">
            <div>
                <dt class="text-xs text-gray-500">Client</dt>
                <dd class="mt-0.5 font-medium">{{ $project->client_name }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Price</dt>
                <dd class="mt-0.5 font-medium">{{ $project->currency }} {{ number_format($project->price, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Deadline</dt>
                <dd class="mt-0.5 font-medium">{{ $project->deadline ? $project->deadline->format('d M Y') : 'Not set' }}</dd>
            </div>
        </dl>
    </section>

    @if ($closed)
        <div class="card text-center">
            <p class="font-medium">This project is closed</p>
            <p class="mt-1 text-sm text-gray-500">No further decisions can be made.</p>
        </div>
    @else
        @if ($pendingVersion)
            <section class="card mb-6">
                <h2 class="mb-1 font-semibold">Scope for your approval</h2>
                <p class="mb-5 text-sm text-gray-500">Version {{ $pendingVersion->version_number }}. Please read it carefully.</p>
                @include('projects._scope-summary', ['version' => $pendingVersion])
            </section>

            <section class="card mb-6">
                <h2 class="mb-4 font-semibold">Your decision</h2>
                @include('client._decision-form', [
                    'action' => route('client.scope.decide', $token),
                    'otherValue' => 'changes',
                    'approveTitle' => 'Approve this scope',
                    'approveHelp' => 'I agree that this is the work to be done.',
                    'otherTitle' => 'Ask for changes',
                    'otherHelp' => 'Something is missing or not right.',
                    'noteLabel' => 'What should be changed?',
                    'confirmText' => 'I have read and agree to this scope.',
                ])
            </section>
        @elseif ($approvedVersion)
            <section class="card mb-6">
                <h2 class="mb-1 font-semibold">Approved scope</h2>
                <p class="mb-5 text-sm text-gray-500">
                    Version {{ $approvedVersion->version_number }}
                    @if ($approvedVersion->approved_at)
                        approved on {{ $approvedVersion->approved_at->format('d M Y') }}
                    @endif
                    @if ($approvedVersion->approved_by_name)
                        by {{ $approvedVersion->approved_by_name }}
                    @endif
                </p>
                @include('projects._scope-summary', ['version' => $approvedVersion])
            </section>
        @else
            <div class="card text-center">
                <p class="font-medium">Nothing to review yet</p>
                <p class="mt-1 text-sm text-gray-500">Your freelancer has not sent a scope for approval.</p>
            </div>
        @endif

        @if ($awaitingChangeRequests->isNotEmpty())
            <section class="card">
                <h2 class="mb-1 font-semibold">Extra work waiting for you</h2>
                <p class="mb-4 text-sm text-gray-500">These requests are outside the approved scope and need your decision.</p>

                @foreach ($awaitingChangeRequests as $changeRequest)
                    <a href="{{ route('client.change-request', [$token, $changeRequest]) }}"
                       class="flex items-center justify-between gap-3 border-t border-gray-100 py-3 first:border-0 hover:text-blue-600">
                        <span class="min-w-0 truncate text-sm font-medium">{{ $changeRequest->title ?: 'Extra work' }}</span>
                        <span class="shrink-0 text-sm">
                            @if ($changeRequest->extra_cost !== null)
                                {{ $project->currency }} {{ number_format($changeRequest->extra_cost, 2) }}
                            @endif
                            &rarr;
                        </span>
                    </a>
                @endforeach
            </section>
        @endif
    @endif
@endsection
