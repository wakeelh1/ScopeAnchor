@props(['status' => null])

@php
    $value = $status?->value;

    $colors = [
        // Project status
        'draft' => 'bg-gray-100 text-gray-700',
        'awaiting_approval' => 'bg-amber-100 text-amber-800',
        'active' => 'bg-green-100 text-green-800',
        'completed' => 'bg-blue-100 text-blue-800',
        'cancelled' => 'bg-gray-100 text-gray-500',
        // Scope version status
        'pending_approval' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-green-100 text-green-800',
        'superseded' => 'bg-gray-100 text-gray-500',
        // Scope item type
        'deliverable' => 'bg-blue-100 text-blue-800',
        'exclusion' => 'bg-red-100 text-red-800',
        'note' => 'bg-gray-100 text-gray-700',
        // AI verdict
        'included' => 'bg-green-100 text-green-800',
        'extra' => 'bg-red-100 text-red-800',
        'unclear' => 'bg-amber-100 text-amber-800',
        // Change request status
        'pending_review' => 'bg-amber-100 text-amber-800',
        'awaiting_client' => 'bg-blue-100 text-blue-800',
        'closed_included' => 'bg-green-100 text-green-800',
        'dismissed' => 'bg-gray-100 text-gray-500',
        'rejected' => 'bg-red-100 text-red-800',
    ];


    $class = $colors[$value] ?? 'bg-gray-100 text-gray-700';
@endphp

@if ($status)
    <span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {$class}"]) }}>
        {{ $status->label() }}
    </span>
@endif
