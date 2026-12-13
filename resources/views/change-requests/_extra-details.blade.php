<dl class="grid gap-4 sm:grid-cols-3">
    <div>
        <dt class="text-xs text-gray-500">Title</dt>
        <dd class="mt-0.5 text-sm font-medium">{{ $changeRequest->title ?: 'Extra work' }}</dd>
    </div>
    <div>
        <dt class="text-xs text-gray-500">Extra cost</dt>
        <dd class="mt-0.5 text-sm font-medium">
            {{ $changeRequest->extra_cost !== null ? $project->currency.' '.number_format($changeRequest->extra_cost, 2) : 'None' }}
        </dd>
    </div>
    <div>
        <dt class="text-xs text-gray-500">Extra days</dt>
        <dd class="mt-0.5 text-sm font-medium">{{ $changeRequest->extra_days ?: 'None' }}</dd>
    </div>
</dl>

@if ($changeRequest->freelancer_note)
    <p class="mt-4 whitespace-pre-line text-sm text-gray-600">{{ $changeRequest->freelancer_note }}</p>
@endif
