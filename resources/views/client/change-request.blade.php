@extends('layouts.client')

@section('title', $changeRequest->title ?: 'Extra work')

@section('content')
    <a href="{{ route('client.scope', $token) }}" class="link text-sm">&larr; Back to the project</a>

    <div class="mb-6 mt-3">
        <h1 class="text-xl font-semibold">{{ $changeRequest->title ?: 'Extra work' }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ $project->title }}</p>
    </div>

    <section class="card mb-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs text-gray-500">Extra cost</dt>
                <dd class="mt-0.5 font-medium">
                    {{ $changeRequest->extra_cost !== null ? $project->currency.' '.number_format($changeRequest->extra_cost, 2) : 'No extra cost' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500">Extra time</dt>
                <dd class="mt-0.5 font-medium">
                    {{ $changeRequest->extra_days ? $changeRequest->extra_days.' '.\Illuminate\Support\Str::plural('day', $changeRequest->extra_days) : 'No extra time' }}
                </dd>
            </div>
        </dl>

        <div class="mt-5 border-t border-gray-100 pt-4">
            <p class="text-xs text-gray-500">Your request</p>
            <p class="mt-1 whitespace-pre-line text-sm">{{ $changeRequest->client_message }}</p>
        </div>

        @if ($changeRequest->freelancer_note)
            <div class="mt-5 border-t border-gray-100 pt-4">
                <p class="text-xs text-gray-500">Note from {{ $project->user->name }}</p>
                <p class="mt-1 whitespace-pre-line text-sm">{{ $changeRequest->freelancer_note }}</p>
            </div>
        @endif
    </section>

    @if ($changeRequest->status === \App\Enums\ChangeRequestStatus::AwaitingClient)
        <section class="card">
            <h2 class="mb-4 font-semibold">Your decision</h2>
            @include('client._decision-form', [
                'action' => route('client.change-request.decide', [$token, $changeRequest]),
                'otherValue' => 'reject',
                'approveTitle' => 'Approve this extra work',
                'approveHelp' => 'I accept the cost and time above, and the scope will be updated.',
                'otherTitle' => 'Reject this request',
                'otherHelp' => 'The scope stays as it was.',
                'noteLabel' => 'Why do you reject it?',
                'confirmText' => 'I agree to the extra cost and time shown above.',
            ])
        </section>
    @else
        <section class="card">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="font-semibold">Decision</h2>
                <x-status-badge :status="$changeRequest->status" />
            </div>

            <p class="text-sm text-gray-600">
                @if ($changeRequest->client_signed_name)
                    Signed by {{ $changeRequest->client_signed_name }}
                @endif
                @if ($changeRequest->client_decided_at)
                    on {{ $changeRequest->client_decided_at->format('d M Y, H:i') }}.
                @endif
            </p>

            @if ($changeRequest->client_note)
                <p class="mt-2 whitespace-pre-line text-sm text-gray-600">{{ $changeRequest->client_note }}</p>
            @endif
        </section>
    @endif
@endsection
