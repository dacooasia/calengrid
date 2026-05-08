<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Concerns;

use Carbon\{CarbonImmutable, CarbonInterface};
use Dacoo\Calengrid\Support\CalendarView;
use Illuminate\Contracts\Support\Arrayable;

trait BuildsCalendarLayout
{
    /**
     * @return array{
     *   view: string,
     *   title: string,
     *   startsAt: string,
     *   endsAt: string,
     *   weekdays: array<int, string>,
     *   cells: array<int, array<string, mixed>>,
     *   weeks: array<int, array<string, mixed>>
     * }
     */
    public function monthGrid(?CarbonImmutable $cursor = null): array
    {
        $cursor ??= $this->cursorDate();
        ['start' => $start, 'end' => $end] = $this->viewWindow(CalendarView::Month, $cursor);
        $events = $this->eventsInRange($start, $end);
        $cells = [];

        for ($date = $start; $date->lessThan($end); $date = $date->addDay()) {
            $key = $date->toDateString();

            $cells[] = [
                'date' => $key,
                'day' => $date->day,
                'label' => $date->isoFormat($this->dateFormat('day_label', 'ddd D')),
                'isCurrentMonth' => $date->month === $cursor->month,
                'isToday' => $date->isToday(),
                'events' => $events['days'][$key]['events'] ?? [],
            ];
        }

        return [
            'view' => CalendarView::Month->value,
            'title' => $cursor->isoFormat($this->dateFormat('month_title', 'MMMM YYYY')),
            'startsAt' => $start->toDateString(),
            'endsAt' => $end->toDateString(),
            'weekdays' => $this->weekdaysStartingAt($start),
            'cells' => $cells,
            'weeks' => $this->monthWeeks($cells, $events['events']),
        ];
    }

    /**
     * @return array{
     * view: string, 
     * title: string, 
     * startsAt: string, 
     * endsAt: string, 
     * days: array<int, array<string, mixed>>, 
     * slots: array<int, array<string, mixed>>,
     * now: array{date: string, label: string, topPercent: float}|null}
     */
    public function weekGrid(?CarbonImmutable $cursor = null, ?int $slotMinutes = null): array
    {
        $cursor ??= $this->cursorDate();
        $slotMinutes ??= $this->defaultSlotMinutes();
        ['start' => $start, 'end' => $end] = $this->viewWindow(CalendarView::Week, $cursor);

        return [
            'view' => CalendarView::Week->value,
            'title' => $this->formatRangeTitle($start, $end->subDay()),
            'startsAt' => $start->toDateString(),
            'endsAt' => $end->toDateString(),
            'days' => $this->daysForRange($start, $end, $slotMinutes),
            'slots' => $this->timeSlots($slotMinutes),
            'now' => $this->nowIndicator($start, $end),
        ];
    }

    /**
     * @return array{
     * view: string, 
     * title: string, 
     * startsAt: string, 
     * endsAt: string, 
     * days: array<int, array<string, mixed>>, 
     * slots: array<int, array<string, mixed>>, 
     * now: array{date: string, label: string, topPercent: float}|null}
     */
    public function dayGrid(?CarbonImmutable $cursor = null, ?int $slotMinutes = null): array
    {
        $cursor ??= $this->cursorDate();
        $slotMinutes ??= $this->defaultSlotMinutes();
        ['start' => $start, 'end' => $end] = $this->viewWindow(CalendarView::Day, $cursor);

        return [
            'view' => CalendarView::Day->value,
            'title' => $cursor->isoFormat($this->dateFormat('day_title', 'dddd, MMMM D, YYYY')),
            'startsAt' => $start->toDateString(),
            'endsAt' => $end->toDateString(),
            'days' => $this->daysForRange($start, $end, $slotMinutes),
            'slots' => $this->timeSlots($slotMinutes),
            'now' => $this->nowIndicator($start, $end),
        ];
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function viewWindow(CalendarView $view, ?CarbonImmutable $cursor = null): array
    {
        $cursor ??= $this->cursorDate();

        return match ($view) {
            CalendarView::Month => [
                'start' => $cursor->startOfMonth()->startOfWeek($this->firstDayOfWeek()),
                'end' => $cursor->startOfMonth()->startOfWeek($this->firstDayOfWeek())->addDays(42),
            ],
            CalendarView::Week => [
                'start' => $cursor->startOfWeek($this->firstDayOfWeek())->startOfDay(),
                'end' => $cursor->startOfWeek($this->firstDayOfWeek())->startOfDay()->addWeek(),
            ],
            CalendarView::Day => [
                'start' => $cursor->startOfDay(),
                'end' => $cursor->startOfDay()->addDay(),
            ],
        };
    }

    /**
     * @return array{
     * events: array<int, array<string, mixed>>, 
     * days: array<string, array{
     * events: array<int, array<string, mixed>>, 
     * allDayEvents: array<int, array<string, mixed>>, 
     * timedEvents: array<int, array<string, mixed>>}>
     * }
     */
    public function eventsInRange(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $timezone = data_get($this->getCalendarOptions(), 'timeZone');

        $events = collect($this->fetchEvents([
            'start' => $start->toIso8601String(),
            'end' => $end->toIso8601String(),
            'timezone' => (string) ($timezone ?? config('app.timezone', 'UTC')),
        ]))
            ->map(fn (mixed $event): array => $this->normalizeEvent($event))
            ->filter(fn (array $event): bool => $this->eventIntersectsRange($event, $start, $end))
            ->values()
            ->all();

        $days = [];

        foreach ($events as $event) {
            foreach ($this->eventDates($event, $start, $end) as $date) {
                $key = $date->toDateString();

                $days[$key] ??= [
                    'events' => [],
                    'allDayEvents' => [],
                    'timedEvents' => [],
                ];

                $days[$key]['events'][] = $event;

                if ($event['allDay']) {
                    $days[$key]['allDayEvents'][] = $event;

                    continue;
                }

                if ($date->isSameDay($event['startDate'])) {
                    $days[$key]['timedEvents'][] = $event;
                }
            }
        }

        foreach ($days as $key => $day) {
            $days[$key]['timedEvents'] = $this->positionTimedEvents($day['timedEvents']);
        }

        return [
            'events' => $events,
            'days' => $days,
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>
     */
    public function eventPayload(array $event): array
    {
        unset($event['startDate'], $event['endDate']);

        return $event;
    }

    /**
     * @param  array<int, array<string, mixed>>  $cells
     * @param  array<int, array<string, mixed>>  $events
     * @return array<int, array<string, mixed>>
     */
    protected function monthWeeks(array $cells, array $events): array
    {
        return collect($cells)
            ->chunk(7)
            ->values()
            ->map(function ($weekCells) use ($events): array {
                $weekCells = $weekCells->values();
                $weekStart = CarbonImmutable::parse($weekCells->first()['date'])->startOfDay();
                $weekEnd = $weekStart->addWeek();
                $layout = $this->limitMonthSegmentsForWeek(
                    $this->monthSegmentsForWeek($events, $weekStart, $weekEnd),
                );

                return [
                    'startsAt' => $weekStart->toDateString(),
                    'endsAt' => $weekEnd->toDateString(),
                    'cells' => $weekCells->all(),
                    'segments' => $layout['segments'],
                    'hiddenSegments' => $layout['hiddenSegments'],
                    'more' => $layout['more'],
                    'laneCount' => $layout['laneCount'],
                    'hasMore' => $layout['hasMore'],
                ];
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $events
     * @return array<int, array<string, mixed>>
     */
    protected function monthSegmentsForWeek(array $events, CarbonImmutable $weekStart, CarbonImmutable $weekEnd): array
    {
        $segments = [];

        foreach ($events as $event) {
            $segment = $this->monthSegmentForEvent($event, $weekStart, $weekEnd);

            if ($segment !== null) {
                $segments[] = $segment;
            }
        }

        return $this->assignMonthSegmentLanes($segments);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<string, mixed>|null
     */
    protected function monthSegmentForEvent(array $event, CarbonImmutable $weekStart, CarbonImmutable $weekEnd): ?array
    {
        if (! $this->eventIntersectsRange($event, $weekStart, $weekEnd)) {
            return null;
        }

        $segmentStart = $event['startDate']->max($weekStart)->startOfDay();
        $segmentEnd = $event['endDate']->min($weekEnd);

        if ($segmentEnd->isStartOfDay()) {
            $segmentEnd = $segmentEnd->subSecond();
        }

        $segmentEnd = $segmentEnd->startOfDay();

        if ($segmentStart->greaterThan($segmentEnd)) {
            return null;
        }

        $startColumn = (int) $weekStart->diffInDays($segmentStart);
        $endColumn = (int) $weekStart->diffInDays($segmentEnd);

        return [
            ...$event,
            'segmentStart' => $segmentStart->toDateString(),
            'segmentEnd' => $segmentEnd->toDateString(),
            'startColumn' => $startColumn,
            'endColumn' => $endColumn,
            'gridColumnStart' => $startColumn + 1,
            'gridColumnEnd' => $endColumn + 2,
            'span' => $endColumn - $startColumn + 1,
            'isContinuationStart' => $event['startDate']->lessThan($weekStart),
            'isContinuationEnd' => $event['endDate']->greaterThan($weekEnd),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $segments
     * @return array<int, array<string, mixed>>
     */
    protected function assignMonthSegmentLanes(array $segments): array
    {
        usort($segments, fn (array $first, array $second): int => strcmp($first['segmentStart'], $second['segmentStart'])
            ?: ($second['span'] <=> $first['span'])
            ?: ($first['startDate']->getTimestamp() <=> $second['startDate']->getTimestamp())
            ?: strcmp((string) ($first['id'] ?? $first['title']), (string) ($second['id'] ?? $second['title'])));

        $laneEndColumns = [];
        $positioned = [];

        foreach ($segments as $segment) {
            $lane = 0;

            while (isset($laneEndColumns[$lane]) && $laneEndColumns[$lane] >= $segment['startColumn']) {
                $lane++;
            }

            $laneEndColumns[$lane] = $segment['endColumn'];

            $positioned[] = [
                ...$segment,
                'lane' => $lane,
            ];
        }

        usort($positioned, fn (array $first, array $second): int => ($first['lane'] <=> $second['lane'])
            ?: ($first['startColumn'] <=> $second['startColumn'])
            ?: ($second['span'] <=> $first['span']));

        return $positioned;
    }

    /**
     * @param  array<int, array<string, mixed>>  $segments
     * @return array{segments: array<int, array<string, mixed>>, hiddenSegments: array<int, array<string, mixed>>, more: array<int, array<string, mixed>>, laneCount: int, hasMore: bool}
     */
    protected function limitMonthSegmentsForWeek(array $segments, ?int $maxVisibleLanes = null): array
    {
        $maxVisibleLanes ??= $this->maxVisibleMonthLanes();

        $visibleSegments = [];
        $hiddenSegments = [];

        foreach ($segments as $segment) {
            if ($segment['lane'] < $maxVisibleLanes) {
                $visibleSegments[] = $segment;

                continue;
            }

            $hiddenSegments[] = $segment;
        }

        $more = [];

        for ($column = 0; $column < 7; $column++) {
            $count = count(array_filter(
                $hiddenSegments,
                fn (array $segment): bool => $segment['startColumn'] <= $column && $segment['endColumn'] >= $column,
            ));

            if ($count === 0) {
                continue;
            }

            $more[] = [
                'date' => CarbonImmutable::parse($segments[0]['segmentStart'])->startOfWeek($this->firstDayOfWeek())->addDays($column)->toDateString(),
                'column' => $column,
                'gridColumnStart' => $column + 1,
                'gridColumnEnd' => $column + 2,
                'count' => $count,
            ];
        }

        return [
            'segments' => $visibleSegments,
            'hiddenSegments' => $hiddenSegments,
            'more' => $more,
            'laneCount' => empty($visibleSegments) ? 0 : max(array_column($visibleSegments, 'lane')) + 1,
            'hasMore' => $more !== [],
        ];
    }

    protected function cursorDate(): CarbonImmutable
    {
        $cursor = property_exists($this, 'cursor') ? $this->cursor : null;

        return filled($cursor)
            ? CarbonImmutable::parse($cursor)
            : CarbonImmutable::today();
    }

    protected function firstDayOfWeek(): int
    {
        return (int) data_get($this->getCalendarOptions(), 'firstDay', CarbonInterface::MONDAY);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function daysForRange(CarbonImmutable $start, CarbonImmutable $end, int $slotMinutes): array
    {
        $events = $this->eventsInRange($start, $end);
        $days = [];

        for ($date = $start; $date->lessThan($end); $date = $date->addDay()) {
            $key = $date->toDateString();

            $allDayEvents = $events['days'][$key]['allDayEvents'] ?? [];

            $maxAllDay = $this->maxVisibleAllDayEvents();

            $days[] = [
                'date' => $key,
                'label' => $date->isoFormat($this->dateFormat('day_label', 'ddd D')),
                'isToday' => $date->isToday(),
                'allDayEvents' => array_slice($allDayEvents, 0, $maxAllDay),
                'hiddenAllDayEvents' => array_slice($allDayEvents, $maxAllDay),
                'allDayMoreCount' => max(0, count($allDayEvents) - $maxAllDay),
                'timedEvents' => $this->timedEventsForDay($events['events'], $date, $date->addDay()),
                'slotMinutes' => $slotMinutes,
            ];
        }

        return $days;
    }

    /**
     * @param  array<int, array<string, mixed>>  $events
     * @return array<int, array<string, mixed>>
     */
    protected function timedEventsForDay(array $events, CarbonImmutable $dayStart, CarbonImmutable $dayEnd): array
    {
        $timedEvents = [];

        foreach ($events as $event) {
            if ($event['allDay'] || ! $this->eventIntersectsRange($event, $dayStart, $dayEnd)) {
                continue;
            }

            $segmentStart = $event['startDate']->max($dayStart);
            $segmentEnd = $event['endDate']->min($dayEnd);

            if ($segmentStart->greaterThanOrEqualTo($segmentEnd)) {
                continue;
            }

            $timedEvents[] = [
                ...$event,
                'startDate' => $segmentStart,
                'endDate' => $segmentEnd,
                'segmentStart' => $segmentStart->toIso8601String(),
                'segmentEnd' => $segmentEnd->toIso8601String(),
                'isContinuationStart' => $event['startDate']->lessThan($dayStart),
                'isContinuationEnd' => $event['endDate']->greaterThan($dayEnd),
            ];
        }

        return $this->positionTimedEvents($timedEvents);
    }

    /**
     * @return array<int, array{label: string, time: string, offset: int}>
     */
    protected function timeSlots(int $slotMinutes): array
    {
        $slots = [];

        for ($minutes = 0; $minutes < 1440; $minutes += $slotMinutes) {
            $slotTime = CarbonImmutable::today()->startOfDay()->addMinutes($minutes);

            $slots[] = [
                'label' => $this->formatTimeLabel($slotTime),
                'time' => sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60),
                'offset' => $minutes,
            ];
        }

        return $slots;
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizeEvent(mixed $event): array
    {
        if ($event instanceof Arrayable) {
            $event = $event->toArray();
        }

        $event = is_array($event) ? $event : [];
        $startDate = CarbonImmutable::parse($event['start'] ?? 'now');
        $endDate = filled($event['end'] ?? null) ? CarbonImmutable::parse($event['end']) : null;
        $allDay = (bool) ($event['allDay'] ?? false);

        if (! $endDate) {
            $endDate = $allDay ? $startDate->addDay() : $startDate->addHour();
        }

        if ($endDate->lessThanOrEqualTo($startDate)) {
            $endDate = $startDate->addMinutes($this->defaultEventDurationMinutes());
        }

        return [
            ...$event,
            'id' => $event['id'] ?? null,
            'title' => (string) ($event['title'] ?? ''),
            'allDay' => $allDay,
            'start' => $startDate->toIso8601String(),
            'end' => $endDate->toIso8601String(),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'backgroundColor' => $event['backgroundColor'] ?? null,
            'borderColor' => $event['borderColor'] ?? null,
            'textColor' => $event['textColor'] ?? null,
            'startTimeLabel' => $allDay ? null : $this->formatTimeLabel($startDate),
            'endTimeLabel' => $allDay ? null : $this->formatTimeLabel($endDate),
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function eventIntersectsRange(array $event, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return $event['startDate']->lessThan($end) && $event['endDate']->greaterThan($start);
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array<int, CarbonImmutable>
     */
    protected function eventDates(array $event, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $dates = [];
        $eventStart = $event['startDate']->max($start)->startOfDay();
        $eventEnd = $event['endDate']->min($end);

        if ($eventEnd->isStartOfDay()) {
            $eventEnd = $eventEnd->subSecond();
        }

        for ($date = $eventStart; $date->lessThanOrEqualTo($eventEnd); $date = $date->addDay()) {
            $dates[] = $date;
        }

        return $dates;
    }

    /**
     * @param  array<int, array<string, mixed>>  $events
     * @return array<int, array<string, mixed>>
     */
    protected function positionTimedEvents(array $events): array
    {
        usort($events, fn (array $first, array $second): int => $first['startDate']->getTimestamp() <=> $second['startDate']->getTimestamp());

        $columns = [];
        $positioned = [];
        $maxColumns = 1;

        foreach ($events as $event) {
            $column = 0;

            while (isset($columns[$column]) && $columns[$column]->greaterThan($event['startDate'])) {
                $column++;
            }

            $columns[$column] = $event['endDate'];
            $maxColumns = max($maxColumns, count($columns));

            $positioned[] = [
                ...$event,
                'column' => $column,
                'columnCount' => 1,
                'topPercent' => $this->minutesFromStartOfDay($event['startDate']) / 1440 * 100,
                'heightPercent' => max(2, $event['startDate']->diffInMinutes($event['endDate']) / 1440 * 100),
            ];
        }

        return array_map(fn (array $event): array => [
            ...$event,
            'columnCount' => $maxColumns,
            'widthPercent' => 100 / $maxColumns,
            'leftPercent' => $event['column'] * (100 / $maxColumns),
        ], $positioned);
    }

    protected function minutesFromStartOfDay(CarbonImmutable $date): int
    {
        return ($date->hour * 60) + $date->minute;
    }

    protected function formatTimeLabel(CarbonImmutable $time): string
    {
        return $time->isoFormat((string) data_get($this->getCalendarOptions(), 'timeLabelFormat', 'HH:mm'));
    }

    /**
     * @return array{date: string, label: string, topPercent: float}|null
     */
    protected function nowIndicator(CarbonImmutable $start, CarbonImmutable $end): ?array
    {
        $now = CarbonImmutable::now((string) data_get($this->getCalendarOptions(), 'timeZone', config('app.timezone', 'UTC')));

        if ($now->lessThan($start) || $now->greaterThanOrEqualTo($end)) {
            return null;
        }

        return [
            'date' => $now->toDateString(),
            'label' => $this->formatTimeLabel($now),
            'topPercent' => $this->minutesFromStartOfDay($now) / 1440 * 100,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function weekdaysStartingAt(CarbonImmutable $start): array
    {
        return collect(range(0, 6))
            ->map(fn (int $offset): string => $start->addDays($offset)->isoFormat('dddd'))
            ->all();
    }

    protected function formatRangeTitle(CarbonImmutable $start, CarbonImmutable $end): string
    {
        if ($start->isSameMonth($end)) {
            return $start->isoFormat('MMM D').' - '.$end->isoFormat('D, YYYY');
        }

        return $start->isoFormat('MMM D').' - '.$end->isoFormat('MMM D, YYYY');
    }

    protected function defaultSlotMinutes(): int
    {
        return (int) config('calengrid.slot_minutes', 30);
    }

    protected function defaultEventDurationMinutes(): int
    {
        return (int) config('calengrid.default_event_duration_minutes', 30);
    }

    protected function maxVisibleMonthLanes(): int
    {
        return (int) config('calengrid.month.max_visible_lanes', 3);
    }

    protected function maxVisibleAllDayEvents(): int
    {
        return (int) config('calengrid.week.max_visible_all_day_events', 3);
    }

    protected function dateFormat(string $key, string $default): string
    {
        return (string) config("calengrid.date_formats.{$key}", $default);
    }
}
