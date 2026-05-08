<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Locale
    |--------------------------------------------------------------------------
    |
    | Locale used by Carbon's isoFormat() when rendering month names, weekday
    | labels, and other localized date strings on the calendar. Defaults to
    | the application locale.
    |
    */

    'locale' => config('app.locale', 'en'),

    /*
    |--------------------------------------------------------------------------
    | First Day of the Week
    |--------------------------------------------------------------------------
    |
    | The day the week starts on in month and week views.
    | 0 = Sunday, 1 = Monday, ..., 6 = Saturday.
    |
    */

    'first_day' => 1,

    /*
    |--------------------------------------------------------------------------
    | Time Label Format
    |--------------------------------------------------------------------------
    |
    | Carbon isoFormat() pattern used for time labels on event badges and the
    | week/day axis (e.g. "HH:mm" → 14:30, "h:mm A" → 2:30 PM).
    |
    */

    'time_label_format' => 'HH:mm',

    /*
    |--------------------------------------------------------------------------
    | Time Slot Minutes
    |--------------------------------------------------------------------------
    |
    | Granularity (in minutes) of the vertical time grid in week and day views.
    | Smaller values give finer rows; common picks are 15, 30, or 60.
    |
    */

    'slot_minutes' => 30,

    /*
    |--------------------------------------------------------------------------
    | Default Event Duration (minutes)
    |--------------------------------------------------------------------------
    |
    | Fallback duration applied when an event has no end time, or when its end
    | is not after its start. Keeps zero-length events from collapsing.
    |
    */

    'default_event_duration_minutes' => 30,

    /*
    |--------------------------------------------------------------------------
    | Initial View
    |--------------------------------------------------------------------------
    |
    | The view rendered on first mount. One of: "month", "week", "day".
    | Subclasses can override by setting $calendarView directly.
    |
    */

    'initial_view' => 'month',

    /*
    |--------------------------------------------------------------------------
    | Now Indicator
    |--------------------------------------------------------------------------
    |
    | Whether to show the moving "current time" line in week and day views.
    |
    */

    'now_indicator' => true,

    /*
    |--------------------------------------------------------------------------
    | Month View
    |--------------------------------------------------------------------------
    |
    | max_visible_lanes — maximum stacked event rows shown per day cell in
    | month view before the rest collapse into a "+N more" affordance.
    |
    */

    'month' => [
        'max_visible_lanes' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Week / Day View
    |--------------------------------------------------------------------------
    |
    | max_visible_all_day_events — maximum all-day events shown in the
    | top all-day row of week and day views before the rest are hidden
    | behind a "+N more" indicator.
    |
    */

    'week' => [
        'max_visible_all_day_events' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Date Formats
    |--------------------------------------------------------------------------
    |
    | Carbon isoFormat() patterns used across the UI. Keys:
    |
    |   day_label            Per-cell day label (e.g. "ddd D" → "Mon 5").
    |   month_title          Title shown above month view ("MMMM YYYY" → "May 2026").
    |   day_title            Title shown above day view ("dddd, MMMM D, YYYY" → "Tuesday, May 5, 2026").
    |   toolbar_month_short  Short month chip in the toolbar ("MMM" → "May").
    |   toolbar_range        Format used for the toolbar's date range label
    |                        ("MMM D, YYYY" → "May 1, 2026").
    |
    */

    'date_formats' => [
        'day_label' => 'ddd D',
        'month_title' => 'MMMM YYYY',
        'day_title' => 'dddd, MMMM D, YYYY',
        'toolbar_month_short' => 'MMM',
        'toolbar_range' => 'MMM D, YYYY',
    ],

];
