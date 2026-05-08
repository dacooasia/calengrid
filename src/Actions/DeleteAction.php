<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Actions;

use Dacoo\Calengrid\Contracts\CalendarWidgetContract;
use Filament\Actions\DeleteAction as BaseDeleteAction;

final class DeleteAction extends BaseDeleteAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->model(fn (CalendarWidgetContract $livewire): ?string => $livewire->getModel());

        $this->record(fn (CalendarWidgetContract $livewire) => $livewire->getRecord());

        $this->visible(fn (CalendarWidgetContract $livewire): bool => filled($livewire->getModel()));

        $this->after(function (CalendarWidgetContract $livewire): void {
            $livewire->clearCalendarRecord();
            $livewire->refreshCalendar();
        });
    }
}
