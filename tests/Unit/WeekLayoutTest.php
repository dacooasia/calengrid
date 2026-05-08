<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;

it('builds seven week days and time slots', function () {
    $grid = calendarLayoutHarness()->weekGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['days'])->toHaveCount(7)
        ->and($grid['slots'])->toHaveCount(48)
        ->and($grid['days'][0]['date'])->toBe('2026-05-11')
        ->and($grid['slots'][18]['label'])->toBe('09:00')
        ->and($grid['slots'][18]['time'])->toBe('09:00:00');
});

it('uses configured time label format for week slots', function () {
    $grid = calendarLayoutHarness(timeLabelFormat: 'h:mm A')->weekGrid(CarbonImmutable::parse('2026-05-15'));

    expect($grid['slots'][18]['label'])->toBe('9:00 AM')
        ->and($grid['slots'][18]['time'])->toBe('09:00:00');
});

it('separates all-day events and positions timed events', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'all-day',
            'title' => 'Milestone',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
        [
            'id' => 'timed',
            'title' => 'Standup',
            'start' => '2026-05-12 06:00:00',
            'end' => '2026-05-12 07:00:00',
        ],
    ])->weekGrid(CarbonImmutable::parse('2026-05-15'));

    $day = collect($grid['days'])->firstWhere('date', '2026-05-12');

    expect($day['allDayEvents'])->toHaveCount(1)
        ->and($day['timedEvents'])->toHaveCount(1)
        ->and($day['timedEvents'][0]['topPercent'])->toBe(25.0)
        ->and(round($day['timedEvents'][0]['heightPercent'], 2))->toBe(4.17);
});

it('splits overlapping timed events into columns', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'first',
            'title' => 'First',
            'start' => '2026-05-12 09:00:00',
            'end' => '2026-05-12 10:00:00',
        ],
        [
            'id' => 'second',
            'title' => 'Second',
            'start' => '2026-05-12 09:30:00',
            'end' => '2026-05-12 10:30:00',
        ],
    ])->weekGrid(CarbonImmutable::parse('2026-05-15'));

    $events = collect($grid['days'])->firstWhere('date', '2026-05-12')['timedEvents'];

    expect($events[0]['column'])->toBe(0)
        ->and($events[1]['column'])->toBe(1)
        ->and($events[0]['columnCount'])->toBe(2)
        ->and($events[1]['columnCount'])->toBe(2);
});

it('splits multi-day timed events into clipped daily segments', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'multi-day',
            'title' => 'Design review',
            'start' => '2026-05-12 01:30:00',
            'end' => '2026-05-14 02:00:00',
        ],
    ])->weekGrid(CarbonImmutable::parse('2026-05-15'));

    $days = collect($grid['days'])->keyBy('date');

    expect($days['2026-05-12']['timedEvents'])->toHaveCount(1)
        ->and($days['2026-05-12']['timedEvents'][0]['topPercent'])->toBe(6.25)
        ->and($days['2026-05-12']['timedEvents'][0]['heightPercent'])->toBe(93.75)
        ->and($days['2026-05-12']['timedEvents'][0]['isContinuationStart'])->toBeFalse()
        ->and($days['2026-05-12']['timedEvents'][0]['isContinuationEnd'])->toBeTrue()
        ->and($days['2026-05-13']['timedEvents'])->toHaveCount(1)
        ->and($days['2026-05-13']['timedEvents'][0]['topPercent'])->toBe(0)
        ->and($days['2026-05-13']['timedEvents'][0]['heightPercent'])->toBe(100.0)
        ->and($days['2026-05-13']['timedEvents'][0]['isContinuationStart'])->toBeTrue()
        ->and($days['2026-05-13']['timedEvents'][0]['isContinuationEnd'])->toBeTrue()
        ->and($days['2026-05-14']['timedEvents'])->toHaveCount(1)
        ->and($days['2026-05-14']['timedEvents'][0]['topPercent'])->toBe(0)
        ->and(round($days['2026-05-14']['timedEvents'][0]['heightPercent'], 2))->toBe(8.33)
        ->and($days['2026-05-14']['timedEvents'][0]['isContinuationStart'])->toBeTrue()
        ->and($days['2026-05-14']['timedEvents'][0]['isContinuationEnd'])->toBeFalse();
});

it('limits week all-day events and counts hidden events', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'one',
            'title' => 'One',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
        [
            'id' => 'two',
            'title' => 'Two',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
        [
            'id' => 'three',
            'title' => 'Three',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
        [
            'id' => 'four',
            'title' => 'Four',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
        [
            'id' => 'five',
            'title' => 'Five',
            'allDay' => true,
            'start' => '2026-05-12',
            'end' => '2026-05-13',
        ],
    ])->weekGrid(CarbonImmutable::parse('2026-05-15'));

    $day = collect($grid['days'])->firstWhere('date', '2026-05-12');

    expect($day['allDayEvents'])->toHaveCount(3)
        ->and($day['hiddenAllDayEvents'])->toHaveCount(2)
        ->and($day['allDayMoreCount'])->toBe(2)
        ->and(collect($day['allDayEvents'])->pluck('id')->all())->toBe(['one', 'two', 'three']);
});

it('exposes formatted time labels on timed week events', function () {
    $grid = calendarLayoutHarness([
        [
            'id' => 'standup',
            'title' => 'Standup',
            'start' => '2026-05-12 09:30:00',
            'end' => '2026-05-12 10:00:00',
        ],
    ])->weekGrid(CarbonImmutable::parse('2026-05-15'));

    $day = collect($grid['days'])->firstWhere('date', '2026-05-12');

    expect($day['timedEvents'][0]['startTimeLabel'])->toBe('09:30')
        ->and($day['timedEvents'][0]['endTimeLabel'])->toBe('10:00');
});
