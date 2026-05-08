<div class="overflow-auto rounded-lg border border-gray-950/10 dark:border-white/10" data-calendar-grid>
    <div class="min-w-2xl md:min-w-0">
        <div class="grid grid-cols-7 bg-gray-50 dark:bg-gray-800">
            @foreach ($grid['weekdays'] as $weekday)
                <div
                    wire:key="calendar-month-weekday-{{ $weekday }}"
                    class="flex min-h-10 items-center justify-center border-e border-gray-950/10 p-2 text-center text-sm font-bold text-gray-600 last:border-e-0 dark:border-white/10 dark:text-gray-300"
                >
                    {{ $weekday }}
                </div>
            @endforeach
        </div>

        @foreach ($grid['weeks'] as $week)
            @php
                $laneCount = max(1, $week['laneCount']);
                $moreRowCount = $week['hasMore'] ? 1 : 0;
                $weekStyle = collect([
                    '--fc-month-cell-min-height: 9.5rem',
                    '--fc-month-event-gap: 0.375rem',
                    '--fc-month-event-height: 1.625rem',
                    '--fc-month-more-height: 1.25rem',
                    '--fc-event-inset-x: 0.5rem',
                    '--fc-event-inset-y: 0.125rem',
                    '--fc-event-gap-x: 0rem',
                    '--fc-event-gap-y: 0.375rem',
                    "--fc-month-lanes: {$laneCount}",
                    "--fc-month-more-rows: {$moreRowCount}",
                    'min-height: max(var(--fc-month-cell-min-height), calc(2.625rem + (var(--fc-month-lanes) * var(--fc-month-event-height)) + ((var(--fc-month-lanes) - 1) * var(--fc-event-gap-y)) + (var(--fc-month-more-rows) * var(--fc-month-more-height)) + 0.5rem))',
                ])->implode('; ');
            @endphp

            <div
                wire:key="calendar-month-week-{{ $week['startsAt'] }}"
                class="relative grid border-t border-gray-950/10 first:border-t-0 dark:border-white/10"
                style="{{ $weekStyle }}"
            >
                <div class="grid min-h-[inherit] grid-cols-7">
                    @foreach ($week['cells'] as $cell)
                        <div
                            wire:key="calendar-month-cell-{{ $cell['date'] }}"
                            @class([
                                'grid min-h-[inherit] gap-1.5 border-e border-gray-950/10 p-2 last:border-e-0 hover:bg-primary-500/10 dark:border-white/10 dark:hover:bg-primary-400/10',
                                'bg-white dark:bg-gray-900' => $cell['isCurrentMonth'],
                                'bg-gray-50/70 dark:bg-gray-800' => ! $cell['isCurrentMonth'],
                            ])
                            data-date="{{ $cell['date'] }}"
                        >
                            <button
                                type="button"
                                @class([
                                    'inline-flex h-7 w-7 items-center justify-center justify-self-start rounded-full text-sm font-bold text-gray-700 dark:text-gray-300',
                                    'bg-primary-600 text-white dark:text-white' => $cell['isToday'],
                                ])
                                wire:click="onDateSelect('{{ $cell['date'] }}', null, true, {'type': 'month'})"
                            >
                                {{ $cell['day'] }}
                            </button>
                        </div>
                    @endforeach
                </div>

                <div
                    class="pointer-events-none absolute inset-x-0 top-10 z-10 grid grid-cols-7 grid-rows-[repeat(var(--fc-month-lanes),var(--fc-month-event-height))_repeat(var(--fc-month-more-rows),var(--fc-month-more-height))] gap-y-(--fc-event-gap-y)"
                    aria-label="Events for week of {{ $week['startsAt'] }}"
                >
                    @foreach ($week['segments'] as $segment)
                        <div
                            wire:key="calendar-month-segment-{{ $week['startsAt'] }}-{{ $segment['id'] ?? $loop->index }}-{{ $segment['segmentStart'] }}"
                            @class([
                                'pointer-events-auto min-w-0 px-[var(--fc-event-inset-x)] py-[var(--fc-event-inset-y)] [&>button]:h-[var(--fc-month-event-height)]',
                                'ps-0 [&>button]:rounded-s-none [&>button]:border-s-0' => $segment['isContinuationStart'],
                                'pe-0 [&>button]:rounded-e-none [&>button]:border-e-0' => $segment['isContinuationEnd'],
                            ])
                            style="grid-column: {{ $segment['gridColumnStart'] }} / {{ $segment['gridColumnEnd'] }}; grid-row: {{ $segment['lane'] + 1 }};"
                        >
                            @include('calengrid::widgets.partials.event', ['event' => $segment, 'timeDisplay' => 'start'])
                        </div>
                    @endforeach

                    @foreach ($week['more'] as $more)
                        <button
                            type="button"
                            wire:key="calendar-month-more-{{ $more['date'] }}"
                            class="pointer-events-auto mx-(--fc-event-inset-x) inline-flex h-(--fc-month-more-height) min-w-0 max-w-[calc(100%-(var(--fc-event-inset-x)*2))] cursor-pointer items-center self-center justify-self-start overflow-hidden rounded-full border border-primary-600/20 bg-primary-50/90 ps-2 pe-2 text-xs font-bold text-primary-700 dark:border-primary-400/30 dark:bg-primary-400/20 dark:text-primary-300"
                            style="grid-column: {{ $more['gridColumnStart'] }} / {{ $more['gridColumnEnd'] }}; grid-row: {{ $week['laneCount'] + 1 }};"
                            wire:click="onDateSelect('{{ $more['date'] }}', null, true, {'type': 'month'})"
                        >
                            +{{ $more['count'] }} more
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
