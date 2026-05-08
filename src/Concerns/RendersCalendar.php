<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Concerns;

use Carbon\CarbonImmutable;
use Dacoo\Calengrid\Actions;
use Dacoo\Calengrid\Support\CalendarView;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Pages\Concerns\InteractsWithHeaderActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Livewire\Attributes\Renderless;

trait RendersCalendar
{
    use BuildsCalendarLayout;
    use ConfiguresCalendar;
    use HandlesCalendarEvents;
    use InteractsWithActions;
    use InteractsWithCalendarRecords;
    use InteractsWithHeaderActions;
    use InteractsWithSchemas;

    public string $calendarView = 'month';

    public string $cursor = '';

    public function mount(): void
    {
        $this->cursor = $this->cursor ?: CarbonImmutable::today()->toDateString();
        $this->calendarView = CalendarView::tryFrom($this->calendarView)?->value
            ?? (CalendarView::tryFrom((string) data_get($this->getCalendarOptions(), 'initialView'))?->value ?? CalendarView::Month->value);
    }

    public function previous(): void
    {
        $cursor = $this->cursorDate();

        $this->cursor = match ($this->currentCalendarView()) {
            CalendarView::Month => $cursor->subMonthNoOverflow()->toDateString(),
            CalendarView::Week => $cursor->subWeek()->toDateString(),
            CalendarView::Day => $cursor->subDay()->toDateString(),
        };
    }

    public function next(): void
    {
        $cursor = $this->cursorDate();

        $this->cursor = match ($this->currentCalendarView()) {
            CalendarView::Month => $cursor->addMonthNoOverflow()->toDateString(),
            CalendarView::Week => $cursor->addWeek()->toDateString(),
            CalendarView::Day => $cursor->addDay()->toDateString(),
        };
    }

    public function today(): void
    {
        $this->cursor = CarbonImmutable::today()->toDateString();
    }

    public function setView(string $view): void
    {
        $this->calendarView = CalendarView::tryFrom($view)?->value ?? CalendarView::Month->value;
        $this->refreshCalendar();
    }

    /**
     * @return array<string, mixed>
     */
    public function currentGrid(): array
    {
        return match ($this->currentCalendarView()) {
            CalendarView::Month => $this->monthGrid(),
            CalendarView::Week => $this->weekGrid(),
            CalendarView::Day => $this->dayGrid(),
        };
    }

    public function currentTitle(): string
    {
        return $this->currentGrid()['title'];
    }

    public function toolbarBadgeMonth(): string
    {
        return $this->cursorDate()->isoFormat($this->dateFormat('toolbar_month_short', 'MMM'));
    }

    public function toolbarBadgeDay(): string
    {
        return (string) $this->cursorDate()->day;
    }

    public function toolbarWeekLabel(): string
    {
        $week = (int) ceil($this->cursorDate()->day / 7);

        return "Week {$week}";
    }

    public function toolbarRangeLabel(): string
    {
        $cursor = $this->cursorDate();
        $rangeFormat = $this->dateFormat('toolbar_range', 'MMM D, YYYY');

        return match ($this->currentCalendarView()) {
            CalendarView::Month => $cursor->startOfMonth()->isoFormat($rangeFormat).' - '.$cursor->endOfMonth()->isoFormat($rangeFormat),
            CalendarView::Week => $this->formatToolbarRange(...array_values($this->viewWindow(CalendarView::Week, $cursor))),
            CalendarView::Day => $cursor->isoFormat($rangeFormat),
        };
    }

    public function currentViewLabel(): string
    {
        return match ($this->currentCalendarView()) {
            CalendarView::Month => __('calengrid::calendar.views.month'),
            CalendarView::Week => __('calengrid::calendar.views.week'),
            CalendarView::Day => __('calengrid::calendar.views.day'),
        };
    }

    #[Renderless]
    public function moveEvent(int|string $id, string $newStart, ?string $newEnd = null, ?string $oldStart = null): bool
    {
        $event = [
            'id' => $id,
            'start' => $newStart,
            'end' => $newEnd,
        ];

        $oldEvent = filled($oldStart) ? ['id' => $id, 'start' => $oldStart] : ['id' => $id];

        return $this->onEventDrop($event, $oldEvent, [], []);
    }

    #[Renderless]
    public function resizeEvent(int|string $id, string $newEnd, ?string $oldEnd = null): bool
    {
        $event = [
            'id' => $id,
            'end' => $newEnd,
        ];

        $oldEvent = filled($oldEnd) ? ['id' => $id, 'end' => $oldEnd] : ['id' => $id];

        return $this->onEventResize($event, $oldEvent, [], [], []);
    }

    public function createAction(): Actions\CreateAction
    {
        return Actions\CreateAction::make();
    }

    public function viewAction(): Actions\ViewAction
    {
        return Actions\ViewAction::make();
    }

    public function editAction(): Actions\EditAction
    {
        return Actions\EditAction::make();
    }

    public function deleteAction(): Actions\DeleteAction
    {
        return Actions\DeleteAction::make();
    }

    /**
     * @return array<int, mixed>
     */
    public function getFormSchema(): array
    {
        return [];
    }

    public function clearCalendarRecord(): void
    {
        $this->record = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->createAction(),
        ];
    }

    protected function currentCalendarView(): CalendarView
    {
        return CalendarView::tryFrom($this->calendarView) ?? CalendarView::Month;
    }

    protected function formatToolbarRange(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $rangeFormat = $this->dateFormat('toolbar_range', 'MMM D, YYYY');

        return $start->isoFormat($rangeFormat).' - '.$end->subDay()->isoFormat($rangeFormat);
    }
}
