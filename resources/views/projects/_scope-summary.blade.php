@php
    $groups = [
        'deliverable' => 'Deliverables',
        'exclusion' => 'Not included',
        'note' => 'Notes',
    ];
    $byType = $version->items->groupBy(fn ($item) => $item->type->value);
@endphp

@if ($version->items->isEmpty())
    <p class="text-sm text-gray-500">No items in this version yet.</p>
@else
    <div class="space-y-5">
        @foreach ($groups as $type => $heading)
            @if ($byType->has($type))
                <div>
                    <h3 class="mb-2 text-sm font-medium text-gray-500">{{ $heading }}</h3>
                    <ul class="space-y-2">
                        @foreach ($byType[$type] as $item)
                            <li class="text-sm">
                                <p class="font-medium">{{ $item->title }}</p>
                                @if ($item->description)
                                    <p class="text-gray-500">{{ $item->description }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </div>
@endif
