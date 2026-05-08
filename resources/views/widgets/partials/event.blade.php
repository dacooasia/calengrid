@php
    $payload = $this->eventPayload($event);
    $timeDisplay = $timeDisplay ?? 'none';
    $timeLabel = match (true) {
        ($event['allDay'] ?? false) => null,
        $timeDisplay === 'start' => $event['startTimeLabel'] ?? null,
        $timeDisplay === 'range' => filled($event['startTimeLabel'] ?? null)
            ? $event['startTimeLabel'] . (filled($event['endTimeLabel'] ?? null) ? '–' . $event['endTimeLabel'] : '')
            : null,
        default => null,
    };
    $style = collect([
        'background-color: ' . ($event['backgroundColor'] ?? 'var(--primary-600)'),
        'border-color: ' . ($event['borderColor'] ?? 'var(--primary-700)'),
        'color: ' . ($event['textColor'] ?? 'white'),
        isset($event['topPercent']) ? 'top: ' . $event['topPercent'] . '%' : null,
        isset($event['heightPercent']) ? 'height: ' . $event['heightPercent'] . '%' : null,
        isset($event['leftPercent']) ? 'left: calc(' . $event['leftPercent'] . '% + var(--fc-event-inset-x, 0px))' : null,
        isset($event['widthPercent']) ? 'width: calc(' . $event['widthPercent'] . '% - (var(--fc-event-inset-x, 0px) * 2) - var(--fc-event-gap-x, 0.25rem))' : null,
    ])->filter()->implode('; ');
@endphp

@php
    $stackTime = $timeDisplay === 'range' && filled($timeLabel);
@endphp

<button
    type="button"
    @class([
        'relative w-full min-w-0 cursor-pointer overflow-hidden rounded-md border py-1 ps-2 pe-2 text-left text-xs font-semibold leading-tight [letter-spacing:0]',
        'inline-flex items-start flex-col justify-between' => $stackTime,
        'inline-flex items-center' => ! $stackTime,
    ])
    style="{{ $style }}"
    data-calendar-event
    data-event-id="{{ $event['id'] ?? '' }}"
    data-event-start="{{ $event['start'] ?? '' }}"
    data-event-end="{{ $event['end'] ?? '' }}"
    wire:click="onEventClick(@js($payload))"
>
    <span 
        @class([
            'min-w-0',
            'w-full line-clamp-3' => $stackTime,
            'flex-1 truncate' => ! $stackTime,
        ])
    >
        {{ $event['title'] }}
    </span>
    @if (filled($timeLabel))
        <span @class([
                'tabular-nums opacity-90',
                'mt-0.5' => $stackTime,
                'ms-2 shrink-0' => ! $stackTime,
            ])
        >
            {{ $timeLabel }}
        </span>
    @endif
</button>
