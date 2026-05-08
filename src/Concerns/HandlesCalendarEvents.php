<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Concerns;

use Carbon\Carbon;
use Dacoo\Calengrid\CalendarPlugin;
use Dacoo\Calengrid\Data\EventData;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Renderless;

trait HandlesCalendarEvents
{
    /**
     * Default implementation queries the configured `$model` for rows whose
     * start/end columns overlap the visible window. Override for custom feeds.
     *
     * @param  array{start: string, end: string, timezone?: string}  $info
     * @return array<int, array<string, mixed>>
     */
    public function fetchEvents(array $info): array
    {
        $model = $this->getModel();

        if (! $model) {
            return [];
        }

        $startColumn = $this->eventStartColumn();
        $endColumn = $this->eventEndColumn();
        $titleColumn = $this->eventTitleColumn();

        return app($model)::query()
            ->where($startColumn, '<', $info['end'])
            ->where($endColumn, '>=', $info['start'])
            ->get()
            ->map(fn (Model $record): array => EventData::make()
                ->id($record->getKey())
                ->title((string) $record->{$titleColumn})
                ->start($record->{$startColumn})
                ->end($record->{$endColumn})
                ->toArray())
            ->all();
    }

    /**
     * @param  array<string, mixed>  $event
     */
    #[Renderless]
    public function onEventClick(array $event): void
    {
        $this->record = $this->recordFromEvent($event);

        if ($this->record instanceof Model) {
            $this->mountAction('view', [
                'calendarEvent' => $event,
                'interaction' => 'click',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $oldEvent
     * @param  array<int, array<string, mixed>>  $relatedEvents
     * @param  array<string, mixed>  $delta
     */
    #[Renderless]
    public function onEventDrop(array $event, array $oldEvent, array $relatedEvents = [], array $delta = []): bool
    {
        $persisted = $this->persistEventDrop($event, $oldEvent, $delta);

        if ($persisted) {
            $this->refreshCalendar();
        }

        return $persisted;
    }

    /**
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $oldEvent
     * @param  array<int, array<string, mixed>>  $relatedEvents
     * @param  array<string, mixed>  $startDelta
     * @param  array<string, mixed>  $endDelta
     */
    #[Renderless]
    public function onEventResize(array $event, array $oldEvent, array $relatedEvents = [], array $startDelta = [], array $endDelta = []): bool
    {
        $persisted = $this->persistEventResize($event, $oldEvent, $endDelta);

        if ($persisted) {
            $this->refreshCalendar();
        }

        return $persisted;
    }

    /**
     * @param  array<string, mixed>|null  $view
     */
    #[Renderless]
    public function onDateSelect(string $start, ?string $end, bool $allDay, ?array $view = null): void
    {
        [$start, $end] = $this->normalizeSelectionDates($start, $end, $allDay);

        $this->record = null;

        $this->mountAction('create', [
            'start' => $start,
            'end' => $end,
            'allDay' => $allDay,
            'view' => $view,
            'interaction' => 'select',
        ]);
    }

    public function refreshCalendar(): void
    {
        $this->dispatch('calengrid:refresh');
    }

    /**
     * Persist a drag-and-drop move. Override in subclasses to plug in custom
     * persistence (e.g. occurrence overrides, project tasks, appointments).
     *
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $oldEvent
     * @param  array<string, mixed>  $delta
     */
    protected function persistEventDrop(array $event, array $oldEvent, array $delta): bool
    {
        return $this->updateRecordTimes($event);
    }

    /**
     * Persist a resize. Override in subclasses for custom persistence.
     *
     * @param  array<string, mixed>  $event
     * @param  array<string, mixed>  $oldEvent
     * @param  array<string, mixed>  $endDelta
     */
    protected function persistEventResize(array $event, array $oldEvent, array $endDelta): bool
    {
        return $this->updateRecordTimes($event);
    }

    /**
     * Default persistence: update an Eloquent record's start/end columns.
     *
     * @param  array<string, mixed>  $event
     */
    protected function updateRecordTimes(array $event): bool
    {
        $record = $this->recordFromEvent($event);

        if (! $record instanceof Model) {
            return false;
        }

        $startColumn = $this->eventStartColumn();
        $endColumn = $this->eventEndColumn();

        if (filled($event['start'] ?? null)) {
            $record->{$startColumn} = $event['start'];
        }

        if (filled($event['end'] ?? null)) {
            $record->{$endColumn} = $event['end'];
        }

        return (bool) $record->save();
    }

    protected function eventStartColumn(): string
    {
        return 'starts_at';
    }

    protected function eventEndColumn(): string
    {
        return 'ends_at';
    }

    protected function eventTitleColumn(): string
    {
        return 'title';
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function recordFromEvent(array $event): ?Model
    {
        $id = data_get($event, 'id');

        if ($id === null || ! $this->getModel()) {
            return null;
        }

        return $this->resolveRecord($id);
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    protected function normalizeSelectionDates(string $start, ?string $end, bool $allDay): array
    {
        $timezone = CalendarPlugin::get()->getTimezone();
        $startDate = Carbon::parse($start, $timezone);
        $endDate = $end ? Carbon::parse($end, $timezone) : null;

        if ($allDay && $endDate) {
            $endDate->subDay()->endOfDay();
        }

        return [
            $startDate->toDateTimeString(),
            $endDate?->toDateTimeString(),
        ];
    }
}
