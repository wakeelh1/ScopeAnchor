@extends('layouts.app')

@section('title', 'Client request')

@section('content')
    @php
        $pending = $changeRequest->status === \App\Enums\ChangeRequestStatus::PendingReview;
    @endphp

    <a href="{{ route('projects.show', $project) }}" class="link text-sm">&larr; Back to project</a>

    <div class="mb-6 mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold">Client request</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $project->title }} &middot; {{ $changeRequest->created_at->format('d M Y, H:i') }}</p>
        </div>
        <x-status-badge :status="$changeRequest->status" />
    </div>

    <section class="card mb-6">
        <p class="text-xs text-gray-500">Client message</p>
        <p class="mt-1 whitespace-pre-line text-sm">{{ $changeRequest->client_message }}</p>
    </section>

    <section class="card mb-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">AI suggestion</h2>

            @if ($pending)
                <form method="POST" action="{{ route('projects.change-requests.recheck', [$project, $changeRequest]) }}"
                      data-loading="Checking...">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Check again</button>
                </form>
            @endif
        </div>

        @if ($changeRequest->ai_status === 'failed')
            <p class="rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">
                AI was not available. Please review this request yourself.
            </p>
        @else
            <div class="mb-2">
                <x-status-badge :status="$changeRequest->ai_verdict" />
            </div>
            <p class="text-sm">{{ $changeRequest->ai_reason }}</p>

            @if ($changeRequest->matchedItem)
                <p class="mt-3 text-sm text-gray-500">
                    Matched scope item:
                    <span class="font-medium text-gray-700">{{ $changeRequest->matchedItem->title }}</span>
                    ({{ $changeRequest->matchedItem->type->label() }})
                </p>
            @endif
        @endif

        <p class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-500">
            This is only a suggestion. You make the final decision.
        </p>
    </section>

    @if ($pending)
        <section class="card">
            <h2 class="mb-4 font-semibold">Your decision</h2>

            <form method="POST" action="{{ route('projects.change-requests.decide', [$project, $changeRequest]) }}"
                  class="space-y-4" data-decision-form data-loading="Saving...">
                @csrf

                <div class="space-y-3">
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="decision" value="included" class="mt-1" @checked(old('decision') === 'included')>
                        <span>
                            <span class="block text-sm font-medium">Already included</span>
                            <span class="block text-xs text-gray-500">It is part of the agreed scope. Nothing to charge.</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="decision" value="extra" class="mt-1" @checked(old('decision') === 'extra')>
                        <span>
                            <span class="block text-sm font-medium">Extra work</span>
                            <span class="block text-xs text-gray-500">Send a price to the client for approval.</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-gray-200 p-3 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="decision" value="dismiss" class="mt-1" @checked(old('decision') === 'dismiss')>
                        <span>
                            <span class="block text-sm font-medium">Dismiss</span>
                            <span class="block text-xs text-gray-500">Not needed or not a real request. Close it.</span>
                        </span>
                    </label>
                </div>

                <div data-show-when="extra" class="space-y-4 rounded-md bg-gray-50 p-4">
                    <div>
                        <label for="title" class="label">Short title of the extra work</label>
                        <input id="title" name="title" type="text" class="input" maxlength="150" value="{{ old('title') }}"
                               placeholder="e.g. Blog section">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="extra_cost" class="label">Extra cost ({{ $project->currency }})</label>
                            <input id="extra_cost" name="extra_cost" type="number" step="0.01" min="0" class="input"
                                   value="{{ old('extra_cost') }}">
                        </div>
                        <div>
                            <label for="extra_days" class="label">Extra days <span class="font-normal text-gray-400">(optional)</span></label>
                            <input id="extra_days" name="extra_days" type="number" min="0" class="input"
                                   value="{{ old('extra_days') }}">
                        </div>
                    </div>

                    <div>
                        <label for="freelancer_note" class="label">Note for the client <span class="font-normal text-gray-400">(optional)</span></label>
                        <textarea id="freelancer_note" name="freelancer_note" rows="3" class="input" maxlength="1000">{{ old('freelancer_note') }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary">Save decision</button>
                </div>
            </form>
        </section>
    @elseif ($changeRequest->status === \App\Enums\ChangeRequestStatus::AwaitingClient)
        <section class="card">
            <h2 class="mb-4 font-semibold">Waiting for the client's answer</h2>
            @include('change-requests._extra-details')
            <p class="mt-4 border-t border-gray-100 pt-3 text-xs text-gray-500">
                The client sees this request on their link page. If they have no link yet, create or email one from the project page.
            </p>
        </section>
    @elseif (in_array($changeRequest->status, [\App\Enums\ChangeRequestStatus::Approved, \App\Enums\ChangeRequestStatus::Rejected], true))
        <section class="card">
            <h2 class="mb-4 font-semibold">Client decision</h2>
            @include('change-requests._extra-details')

            <div class="mt-4 border-t border-gray-100 pt-4 text-sm">
                <p class="text-gray-600">
                    @if ($changeRequest->client_signed_name)
                        Signed by <span class="font-medium text-gray-900">{{ $changeRequest->client_signed_name }}</span>
                    @endif
                    @if ($changeRequest->client_decided_at)
                        on {{ $changeRequest->client_decided_at->format('d M Y, H:i') }}.
                    @endif
                </p>
                @if ($changeRequest->client_note)
                    <p class="mt-2 whitespace-pre-line text-gray-600">{{ $changeRequest->client_note }}</p>
                @endif
            </div>
        </section>
    @else
        <section class="card">
            <h2 class="mb-2 font-semibold">Final decision</h2>
            <p class="text-sm text-gray-600">
                {{ $changeRequest->status->label() }}
                @if ($changeRequest->decided_at)
                    on {{ $changeRequest->decided_at->format('d M Y, H:i') }}.
                @endif
            </p>
        </section>
    @endif
@endsection
