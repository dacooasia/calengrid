# Calengrid User Guide

## Introduction

Calengrid is a Filament v5 calendar plugin rendered entirely with PHP, Blade, Livewire, Alpine, and CSS. It provides month, week, and day views with server-side layout calculations — no FullCalendar or other JavaScript calendar library required. A small Alpine module handles client-side drag and resize interactions and hands off the results to Livewire.

---

## Installation

```bash
composer require dacoo/calengrid
```

Register the plugin in your Filament panel provider:

```php
use Dacoo\Calengrid\CalendarPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            CalendarPlugin::make(),
        ]);
}
```

---

## Quick Start (Eloquent-backed events)

Subclass `CalendarWidget`, point it at a model, and return a Filament form schema. The package queries the model, fills the calendar, and wires up create / view / edit / delete modals plus drag-and-drop persistence automatically:

```php
namespace App\Filament\Widgets;

use App\Models\Event;
use Dacoo\Calengrid\Widgets\CalendarWidget;
use Filament\Forms\Components\{DateTimePicker, TextInput};
use Filament\Schemas\Components\Grid;

class EventCalendar extends CalendarWidget
{
    public string $model = Event::class;

    public function getFormSchema(): array
    {
        return [
            TextInput::make('title')->required(),
            Grid::make(2)->schema([
                DateTimePicker::make('starts_at')->required(),
                DateTimePicker::make('ends_at')->required(),
            ]),
        ];
    }
}
```

By default the package expects columns named `starts_at`, `ends_at`, and `title` on the model. All three are overridable — see [Customizing Column Names](#customizing-column-names).

---

## Configuration

### Global config

Publish the config file:

```bash
php artisan vendor:publish --tag=calengrid-config
```

This creates `config/calengrid.php`. All available keys:

| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `locale` | string | app locale | Carbon `isoFormat()` locale for day/month labels |
| `first_day` | int | `1` | Week start day — `0` = Sunday, `1` = Monday, … `6` = Saturday |
| `time_label_format` | string | `'HH:mm'` | Carbon `isoFormat()` pattern for event time labels and the week/day axis (e.g. `'h:mm A'` → 2:30 PM) |
| `slot_minutes` | int | `30` | Vertical grid granularity in week and day views; common values: `15`, `30`, `60` |
| `default_event_duration_minutes` | int | `30` | Fallback duration when an event has no end time or end equals start |
| `initial_view` | string | `'month'` | View rendered on first mount — `'month'`, `'week'`, or `'day'` |
| `now_indicator` | bool | `true` | Whether to show the moving current-time line in week and day views |
| `month.max_visible_lanes` | int | `3` | Maximum stacked event rows per day cell in month view before the rest collapse into a "+N more" pill |
| `week.max_visible_all_day_events` | int | `3` | Maximum all-day events shown in the week/day all-day strip before a "+N more" indicator |
| `date_formats.day_label` | string | `'ddd D'` | Per-cell day label (e.g. "Mon 5") |
| `date_formats.month_title` | string | `'MMMM YYYY'` | Title above the month grid (e.g. "May 2026") |
| `date_formats.day_title` | string | `'dddd, MMMM D, YYYY'` | Title above the day view (e.g. "Tuesday, May 5, 2026") |
| `date_formats.toolbar_month_short` | string | `'MMM'` | Short month chip in the toolbar (e.g. "May") |
| `date_formats.toolbar_range` | string | `'MMM D, YYYY'` | Toolbar date range label (e.g. "May 1, 2026") |

### Per-widget config overrides

Call `config()` inside your widget to override specific settings for that widget only:

```php
class EventCalendar extends CalendarWidget
{
    public function mount(): void
    {
        $this->config([
            'slot_minutes' => 15,
            'now_indicator' => false,
        ]);
    }
}
```

---

## Calendar Views

| View | Description |
|------|-------------|
| **Month** | 6-row × 7-column grid; events stacked per cell with "+N more" overflow pill |
| **Week** | 7-column time-slotted grid; all-day strip at top; now-indicator line |
| **Day** | Single-column time-slotted; most granular; all-day strip at top |

Users switch views with the toolbar buttons. To set the view shown on first mount:

```php
use Dacoo\Calengrid\Support\CalendarView;

class EventCalendar extends CalendarWidget
{
    public CalendarView $calendarView = CalendarView::Week;
}
```

---

## EventData

When building events manually (e.g. in a custom `fetchEvents()`), use the `EventData` fluent builder:

```php
use Dacoo\Calengrid\Data\EventData;

EventData::make()
    ->id($record->id)
    ->title($record->title)
    ->start($record->starts_at)
    ->end($record->ends_at)
    ->backgroundColor('#6366f1')
    ->toArray()
```

Full API:

| Method | Argument(s) | Description |
|--------|-------------|-------------|
| `id()` | `int\|string` | Record identifier — used to look up the model on click |
| `title()` | `string` | Displayed label on the event block |
| `start()` | `DateTimeInterface\|string` | Start datetime (Carbon, DateTime, or ISO 8601 string) |
| `end()` | `DateTimeInterface\|string\|null` | End datetime; `null` uses `default_event_duration_minutes` |
| `allDay()` | `bool` | Render in the all-day strip instead of the time grid |
| `backgroundColor()` | `string\|null` | CSS color for the event block background (hex, `rgb()`, named color) |
| `borderColor()` | `string\|null` | CSS color for the left-edge accent border |
| `textColor()` | `string\|null` | CSS color for the title text |
| `url()` | `string`, `bool` | URL to navigate to on click; second arg opens in new tab |
| `extendedProps()` | `array` | Arbitrary data passed into the event blade template |
| `extra()` | `array` | Merge additional top-level keys into the event array |

---

## Dynamic Event Colors

Calengrid can automatically read a color column from your model and render each event in its stored color, with a Filament `ColorPicker` field wired up for forms.

**Step 1** — Add a `color` column to your events migration:

```php
$table->string('color')->nullable();
```

**Step 2** — Override `eventColorColumn()` in your widget:

```php
protected function eventColorColumn(): ?string
{
    return 'color';
}
```

**Step 3** — Add `colorPickerField()` to your form schema:

```php
public function getFormSchema(): array
{
    return [
        TextInput::make('title')->required(),
        DateTimePicker::make('starts_at')->required(),
        DateTimePicker::make('ends_at'),
        $this->colorPickerField(),
    ];
}
```

`colorPickerField(?string $column = null)` returns a pre-configured Filament `ColorPicker` that stores hex values. Pass an explicit column name if it differs from `eventColorColumn()`:

```php
$this->colorPickerField('hex_color')
```

Events without a stored color fall back to the panel's primary color.

---

## Customizing Column Names

Override any of the four column methods to match your schema:

```php
protected function eventStartColumn(): string  { return 'begins_at'; }
protected function eventEndColumn(): string    { return 'finishes_at'; }
protected function eventTitleColumn(): string  { return 'name'; }
protected function eventColorColumn(): ?string { return 'hex_color'; }
```

---

## Custom Event Sources (non-Eloquent)

For recurring occurrences, external APIs, or synthetic feeds, override `fetchEvents()`:

```php
public function fetchEvents(array $info): array
{
    return MyCalendarService::getEvents($info['start'], $info['end'])
        ->map(fn ($e) => EventData::make()
            ->id($e->id)
            ->title($e->summary)
            ->start($e->dtStart)
            ->end($e->dtEnd)
            ->toArray())
        ->all();
}
```

`$info` keys passed to `fetchEvents()`:

| Key | Type | Description |
|-----|------|-------------|
| `start` | string | ISO 8601 start of the visible window |
| `end` | string | ISO 8601 end of the visible window |
| `timezone` | string\|null | Timezone from the plugin config (if set) |

---

## Drag-and-Drop / Resize Persistence

When `CalendarPlugin::make()->editable()` is set, users can drag events to move them and resize their bottom edge to extend the end time.

**Default behaviour** — updates the record's start and end columns via Eloquent `save()`.

**Custom persistence** — override one or both methods for custom logic (e.g. recurring event overrides, external API writes):

```php
protected function persistEventDrop(array $event, array $oldEvent, array $delta): bool
{
    $record = $this->resolveRecord($event['id']);
    // update $record using $event['start'] / $event['end']
    return $record->save();
}

protected function persistEventResize(array $event, array $oldEvent, array $endDelta): bool
{
    $record = $this->resolveRecord($event['id']);
    $record->ends_at = $event['end'];
    return $record->save();
}
```

The `$event` array contains the same keys as `EventData::toArray()`. Return `true` to trigger a calendar refresh; `false` leaves the calendar unchanged.

---

## CRUD Actions

When `$model` and `getFormSchema()` are both set, four modal actions are wired automatically:

| Action | Trigger | Behaviour |
|--------|---------|-----------|
| **Create** | "+ Create event" toolbar button | Opens `getFormSchema()` in a modal; saves a new record |
| **View** | Click any event | Opens the form schema read-only; shows Edit + Delete in the footer |
| **Edit** | "Edit" button in view modal | Opens the editable form schema |
| **Delete** | "Delete" button in view modal | Deletes the record and refreshes the calendar |

Customize individual actions by overriding the corresponding method:

```php
public function editAction(): EditAction
{
    return parent::editAction()
        ->successNotificationTitle('Event updated');
}
```

---

## Plugin-level Configuration

```php
CalendarPlugin::make()
    ->editable()              // enable drag-and-drop and resize
    ->selectable()            // enable date-range selection → opens create modal
    ->timezone('America/New_York')
    ->locale('fr')
```

These settings apply to every `CalendarWidget` in the panel. Per-widget overrides take precedence.

---

## Publishing

### Config

```bash
php artisan vendor:publish --tag=calengrid-config
```

Publishes to `config/calengrid.php`. Each setting is documented inline.

### Views

```bash
php artisan vendor:publish --tag=calengrid-views
```

Publishes Blade templates to `resources/views/vendor/calengrid/`. Laravel loads these in preference to the package's bundled views, so any edits override the originals.

Common targets:

- `widgets/calendar.blade.php` — toolbar and view switcher
- `widgets/partials/event.blade.php` — event badge markup (title, time label, colors)
- `widgets/partials/month.blade.php`, `week.blade.php`, `day.blade.php` — per-view grids

> **Note:** Published views are copies. They will not pick up upstream changes when the package is updated — re-publish (or diff) after major upgrades.
