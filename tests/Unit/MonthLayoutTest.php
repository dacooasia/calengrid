<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Dacoo\Calengrid\Concerns\BuildsCalendarLayout;

function calendarLayoutHarness(array $events = [], int $firstDay = 1, string $timeLabelFormat = 'HH:mm'): object
{
    return new class($events, $firstDay, $timeLabelFormat)
    {
        use BuildsCalendarLayout;

        public string $cursor = '2026-05-15';

        public function __construct(protected array $events, protected int $firstDay, protected string $timeLabelFormat) {}

        public function getCalendarOptions(): array
        {
            return [
                'firstDay' => $this->firstDay,
                'timeLabelFormat' => $this->timeLabelFormat,
                'timeZone' => 'UTC',
            ];
        }

        public function fetchEvents(array $info): array
        {
            return $this->events;
        }
    };
}

it('builds a padded month grid from the configured first day', function () {
    $grid = calendarLayoutHarness(firstDay: 1)->monthGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['cells'])->toHaveCount(42)
        ->and($grid['cells'][0]['date'])->toBe('2026-04-27')
        ->and($grid['cells'][0]['isCurrentMonth'])->toBeFalse()
        ->and($grid['cells'][4]['date'])->toBe('2026-05-01')
        ->and($grid['title'])->toBe('May 2026');
});

it('buckets events into matching month cells', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 10,
            'title' => 'Planning',
            'start' => '2026-05-03 09:00:00',
            'end' => '2026-05-03 10:00:00',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $cell = collect($grid['cells'])->firstWhere('date', '2026-05-03');

    expect($cell['events'])->toHaveCount(1)
        ->and($cell['events'][0]['title'])->toBe('Planning');
});

it('builds week rows for the month grid', function () {
    $grid = calendarLayoutHarness(firstDay: 1)->monthGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['cells'])->toHaveCount(42)
        ->and($grid['weeks'])->toHaveCount(6)
        ->and($grid['weeks'][0]['cells'])->toHaveCount(7)
        ->and($grid['weeks'][0]['startsAt'])->toBe('2026-04-27')
        ->and($grid['weeks'][0]['endsAt'])->toBe('2026-05-04')
        ->and($grid['weeks'][5]['startsAt'])->toBe('2026-06-01')
        ->and($grid['weeks'][5]['endsAt'])->toBe('2026-06-08');
});

it('splits a multi-day event into week row segments', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'conference',
            'title' => 'Conference',
            'start' => '2026-05-02 09:00:00',
            'end' => '2026-05-05 17:00:00',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['weeks'][0]['segments'])->toHaveCount(1)
        ->and($grid['weeks'][0]['segments'][0]['segmentStart'])->toBe('2026-05-02')
        ->and($grid['weeks'][0]['segments'][0]['segmentEnd'])->toBe('2026-05-03')
        ->and($grid['weeks'][0]['segments'][0]['startColumn'])->toBe(5)
        ->and($grid['weeks'][0]['segments'][0]['span'])->toBe(2)
        ->and($grid['weeks'][0]['segments'][0]['gridColumnStart'])->toBe(6)
        ->and($grid['weeks'][0]['segments'][0]['gridColumnEnd'])->toBe(8)
        ->and($grid['weeks'][0]['segments'][0]['isContinuationStart'])->toBeFalse()
        ->and($grid['weeks'][0]['segments'][0]['isContinuationEnd'])->toBeTrue()
        ->and($grid['weeks'][1]['segments'])->toHaveCount(1)
        ->and($grid['weeks'][1]['segments'][0]['segmentStart'])->toBe('2026-05-04')
        ->and($grid['weeks'][1]['segments'][0]['segmentEnd'])->toBe('2026-05-05')
        ->and($grid['weeks'][1]['segments'][0]['startColumn'])->toBe(0)
        ->and($grid['weeks'][1]['segments'][0]['span'])->toBe(2)
        ->and($grid['weeks'][1]['segments'][0]['gridColumnStart'])->toBe(1)
        ->and($grid['weeks'][1]['segments'][0]['gridColumnEnd'])->toBe(3)
        ->and($grid['weeks'][1]['segments'][0]['isContinuationStart'])->toBeTrue()
        ->and($grid['weeks'][1]['segments'][0]['isContinuationEnd'])->toBeFalse();
});

it('splits long events across every week boundary', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'launch',
            'title' => 'Launch',
            'allDay' => true,
            'start' => '2026-05-01',
            'end' => '2026-05-12',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $segments = collect($grid['weeks'])->flatMap(fn (array $week): array => $week['segments'])->values();

    expect($segments)->toHaveCount(3)
        ->and($segments[0]['segmentStart'])->toBe('2026-05-01')
        ->and($segments[0]['segmentEnd'])->toBe('2026-05-03')
        ->and($segments[0]['isContinuationStart'])->toBeFalse()
        ->and($segments[0]['isContinuationEnd'])->toBeTrue()
        ->and($segments[1]['segmentStart'])->toBe('2026-05-04')
        ->and($segments[1]['segmentEnd'])->toBe('2026-05-10')
        ->and($segments[1]['isContinuationStart'])->toBeTrue()
        ->and($segments[1]['isContinuationEnd'])->toBeTrue()
        ->and($segments[2]['segmentStart'])->toBe('2026-05-11')
        ->and($segments[2]['segmentEnd'])->toBe('2026-05-11')
        ->and($segments[2]['isContinuationStart'])->toBeTrue()
        ->and($segments[2]['isContinuationEnd'])->toBeFalse();
});

it('clips segments to the visible month window', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'before',
            'title' => 'Started Earlier',
            'allDay' => true,
            'start' => '2026-04-20',
            'end' => '2026-04-29',
        ],
        [
            'id' => 'after',
            'title' => 'Ends Later',
            'allDay' => true,
            'start' => '2026-06-06',
            'end' => '2026-06-15',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $firstWeekSegments = collect($grid['weeks'][0]['segments'])->keyBy('id');
    $lastWeekSegments = collect($grid['weeks'][5]['segments'])->keyBy('id');

    expect($firstWeekSegments['before']['segmentStart'])->toBe('2026-04-27')
        ->and($firstWeekSegments['before']['segmentEnd'])->toBe('2026-04-28')
        ->and($firstWeekSegments['before']['startColumn'])->toBe(0)
        ->and($firstWeekSegments['before']['endColumn'])->toBe(1)
        ->and($firstWeekSegments['before']['isContinuationStart'])->toBeTrue()
        ->and($firstWeekSegments['before']['isContinuationEnd'])->toBeFalse()
        ->and($lastWeekSegments['after']['segmentStart'])->toBe('2026-06-06')
        ->and($lastWeekSegments['after']['segmentEnd'])->toBe('2026-06-07')
        ->and($lastWeekSegments['after']['startColumn'])->toBe(5)
        ->and($lastWeekSegments['after']['endColumn'])->toBe(6)
        ->and($lastWeekSegments['after']['isContinuationStart'])->toBeFalse()
        ->and($lastWeekSegments['after']['isContinuationEnd'])->toBeTrue();
});

it('stacks overlapping month segments into separate lanes', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'a',
            'title' => 'A',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'b',
            'title' => 'B',
            'allDay' => true,
            'start' => '2026-05-05',
            'end' => '2026-05-08',
        ],
        [
            'id' => 'c',
            'title' => 'C',
            'allDay' => true,
            'start' => '2026-05-08',
            'end' => '2026-05-10',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $segments = collect($grid['weeks'][1]['segments'])->keyBy('id');

    expect($segments['a']['lane'])->toBe(0)
        ->and($segments['b']['lane'])->toBe(1)
        ->and($segments['c']['lane'])->toBe(0)
        ->and($grid['weeks'][1]['laneCount'])->toBe(2);
});

it('reuses lanes for non-overlapping month segments', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'early',
            'title' => 'Early',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-06',
        ],
        [
            'id' => 'late',
            'title' => 'Late',
            'allDay' => true,
            'start' => '2026-05-06',
            'end' => '2026-05-08',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $segments = collect($grid['weeks'][1]['segments'])->keyBy('id');

    expect($segments['early']['lane'])->toBe(0)
        ->and($segments['late']['lane'])->toBe(0)
        ->and($grid['weeks'][1]['laneCount'])->toBe(1);
});

it('limits visible month segments to three lanes and adds more indicators', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'one',
            'title' => 'One',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'two',
            'title' => 'Two',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'three',
            'title' => 'Three',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'four',
            'title' => 'Four',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $week = $grid['weeks'][1];
    $more = collect($week['more'])->keyBy('date');

    expect($week['segments'])->toHaveCount(3)
        ->and($week['hiddenSegments'])->toHaveCount(1)
        ->and($week['laneCount'])->toBe(3)
        ->and($week['hasMore'])->toBeTrue()
        ->and($more['2026-05-04']['count'])->toBe(1)
        ->and($more['2026-05-05']['count'])->toBe(1)
        ->and($more['2026-05-06']['count'])->toBe(1);
});

it('does not add more indicators when exactly three events overlap', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'one',
            'title' => 'One',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'two',
            'title' => 'Two',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'three',
            'title' => 'Three',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['weeks'][1]['segments'])->toHaveCount(3)
        ->and($grid['weeks'][1]['hiddenSegments'])->toBeEmpty()
        ->and($grid['weeks'][1]['more'])->toBeEmpty()
        ->and($grid['weeks'][1]['laneCount'])->toBe(3)
        ->and($grid['weeks'][1]['hasMore'])->toBeFalse();
});

it('counts hidden multi-day segments on each touched day', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'one',
            'title' => 'One',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'two',
            'title' => 'Two',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'three',
            'title' => 'Three',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-07',
        ],
        [
            'id' => 'hidden',
            'title' => 'Hidden',
            'allDay' => true,
            'start' => '2026-05-05',
            'end' => '2026-05-08',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $more = collect($grid['weeks'][1]['more'])->keyBy('date');

    expect($grid['weeks'][1]['hiddenSegments'][0]['id'])->toBe('hidden')
        ->and($more)->not->toHaveKey('2026-05-04')
        ->and($more['2026-05-05']['count'])->toBe(1)
        ->and($more['2026-05-06']['count'])->toBe(1)
        ->and($more['2026-05-07']['count'])->toBe(1);
});

it('keeps lower-lane continuous month segments visible', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'long',
            'title' => 'Long',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-09',
        ],
        [
            'id' => 'two',
            'title' => 'Two',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-06',
        ],
        [
            'id' => 'three',
            'title' => 'Three',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-06',
        ],
        [
            'id' => 'hidden',
            'title' => 'Hidden',
            'allDay' => true,
            'start' => '2026-05-04',
            'end' => '2026-05-06',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $segments = collect($grid['weeks'][1]['segments'])->keyBy('id');

    expect($segments)->toHaveKey('long')
        ->and($segments['long']['segmentStart'])->toBe('2026-05-04')
        ->and($segments['long']['segmentEnd'])->toBe('2026-05-08')
        ->and($segments['long']['span'])->toBe(5)
        ->and($grid['weeks'][1]['hiddenSegments'])->toHaveCount(1);
});

it('exposes formatted start and end time labels for timed events', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'maintenance',
            'title' => 'Server maintenance',
            'start' => '2026-05-08 00:09:00',
            'end' => '2026-05-08 00:30:00',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $cell = collect($grid['cells'])->firstWhere('date', '2026-05-08');

    expect($cell['events'][0]['startTimeLabel'])->toBe('00:09')
        ->and($cell['events'][0]['endTimeLabel'])->toBe('00:30')
        ->and($cell['events'][0]['allDay'])->toBeFalse();
});

it('omits time labels for all-day events', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'holiday',
            'title' => 'Holiday',
            'allDay' => true,
            'start' => '2026-05-08',
            'end' => '2026-05-09',
        ],
    ])->monthGrid(CarbonImmutable::parse('2026-05-15'));

    $cell = collect($grid['cells'])->firstWhere('date', '2026-05-08');

    expect($cell['events'][0]['startTimeLabel'])->toBeNull()
        ->and($cell['events'][0]['endTimeLabel'])->toBeNull();
});
