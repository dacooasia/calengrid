<div
    class="grid overflow-auto rounded-lg border border-gray-950/10 [--fc-event-gap-x:0.25rem] [--fc-event-gap-y:0.375rem] [--fc-event-inset-x:0.5rem] [--fc-event-inset-y:0.125rem] [--fc-slot-height:2.5rem] dark:border-white/10"
    data-calendar-grid
    style="--fc-day-count: {{ count($grid['days']) }}; grid-template-columns: 4rem repeat(var(--fc-day-count), minmax(8rem, 1fr)); grid-template-rows: auto auto 1fr;"
>
    <div class="sticky top-0 z-20 min-h-10 border-b border-gray-950/10 bg-gray-50 dark:border-white/10 dark:bg-gray-800"></div>

    @foreach ($grid['days'] as $day)
        <div
            wire:key="calendar-week-header-{{ $day['date'] }}"
            @class([
                'sticky top-0 z-20 flex min-h-10 min-w-32 items-center justify-center border-b border-gray-950/10 bg-gray-50 px-2 text-sm font-bold text-gray-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300',
                'border-e' => ! $loop->last,
                'text-primary-600 dark:text-primary-400' => $day['isToday'],
            ])
            data-date="{{ $day['date'] }}"
        >
            {{ $day['label'] }}
        </div>
    @endforeach

    <div class="min-h-10 border-e border-b border-gray-950/10 bg-gray-50 dark:border-white/10 dark:bg-gray-800"></div>

    @foreach ($grid['days'] as $day)
        <div
            wire:key="calendar-week-all-day-{{ $day['date'] }}"
            @class([
                'grid min-h-10 min-w-0 gap-y-(--fc-event-gap-y) border-b border-gray-950/10 bg-white px-(--fc-event-inset-x) py-1.5 hover:bg-primary-500/10 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-primary-400/10',
                'border-e' => ! $loop->last,
            ])
            data-date="{{ $day['date'] }}"
        >
            @foreach ($day['allDayEvents'] as $event)
                <div class="min-w-0" wire:key="calendar-week-all-day-event-{{ $day['date'] }}-{{ $event['id'] ?? $loop->index }}">
                    @include('calengrid::widgets.partials.event', ['event' => $event])
                </div>
            @endforeach

            @if ($day['allDayMoreCount'] > 0)
                <button
                    type="button"
                    class="inline-flex min-w-0 max-w-full cursor-pointer items-center justify-self-start overflow-hidden rounded-full border border-primary-600/20 bg-primary-50/90 ps-2 pe-2 text-xs font-bold text-primary-700 dark:border-primary-400/30 dark:bg-primary-400/20 dark:text-primary-300"
                    wire:click="onDateSelect('{{ $day['date'] }}', null, true, {'type': 'week'})"
                >
                    +{{ $day['allDayMoreCount'] }} more
                </button>
            @endif
        </div>
    @endforeach

    <div class="relative grid grid-rows-[repeat(48,var(--fc-slot-height))] border-e border-gray-950/10 bg-white text-[0.6875rem] text-gray-500 dark:border-white/10 dark:bg-gray-900 dark:text-gray-400">
        @foreach ($grid['slots'] as $slot)
            <div class="border-b border-gray-950/5 px-1.5 py-0.5 dark:border-white/5">{{ $slot['offset'] % 60 === 0 ? $slot['label'] : '' }}</div>
        @endforeach

        @if (filled($grid['now']))
            <div
                class="pointer-events-none absolute end-2 z-20 -translate-y-1/2 rounded-full bg-violet-50 px-1.5 py-0.5 text-[0.625rem] font-semibold leading-none whitespace-nowrap text-violet-600 ring-1 ring-violet-200 dark:bg-violet-400/10 dark:text-violet-300 dark:ring-violet-400/20"
                style="top: {{ $grid['now']['topPercent'] }}%;"
                aria-hidden="true"
            >
                {{ $grid['now']['label'] }}
            </div>
        @endif
    </div>

    @foreach ($grid['days'] as $day)
        <div
            wire:key="calendar-week-day-{{ $day['date'] }}"
            @class([
                'min-w-32 border-gray-950/10 dark:border-white/10',
                'border-e' => ! $loop->last,
            ])
            data-date="{{ $day['date'] }}"
        >
            <div class="relative grid min-h-[calc(48*var(--fc-slot-height))] grid-rows-[repeat(48,var(--fc-slot-height))] [&>button[data-calendar-event]]:absolute [&>button[data-calendar-event]]:z-10 [&>div]:px-(--fc-event-inset-x) [&>div]:py-(--fc-event-inset-y) [&>div>button[data-calendar-event]]:absolute [&>div>button[data-calendar-event]]:z-10">
                @foreach ($grid['slots'] as $slot)
                    <button
                        type="button"
                        wire:key="calendar-week-slot-{{ $day['date'] }}-{{ $slot['offset'] }}"
                        class="min-h-(--fc-slot-height) cursor-pointer border-b border-gray-950/5 bg-white p-0 hover:bg-primary-500/10 dark:border-white/5 dark:bg-gray-900 dark:hover:bg-primary-400/10"
                        data-date="{{ $day['date'] }}"
                        data-time-offset="{{ $slot['offset'] }}"
                        wire:click="onDateSelect('{{ $day['date'] }} {{ $slot['time'] }}', null, false, {'type': 'week'})"
                    ></button>
                @endforeach

                @if (($grid['now']['date'] ?? null) === $day['date'])
                    <div
                        class="pointer-events-none absolute -start-1 end-0 z-20 h-0.5 -translate-y-1/2 rounded-full bg-violet-500/80 before:absolute before:start-0 before:top-1/2 before:h-2 before:w-2 before:-translate-y-1/2 before:rounded-full before:bg-violet-500 before:ring-2 before:ring-white dark:before:ring-gray-900"
                        style="top: {{ $grid['now']['topPercent'] }}%;"
                        aria-hidden="true"
                    ></div>
                @endif

                @foreach ($day['timedEvents'] as $event)
                    <div wire:key="calendar-week-timed-{{ $day['date'] }}-{{ $event['id'] ?? $loop->index }}">
                        @include('calengrid::widgets.partials.event', ['event' => $event, 'timeDisplay' => ($grid['view'] ?? null) === 'week' ? 'range' : 'start'])
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
