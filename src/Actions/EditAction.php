<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Actions;

use Dacoo\Calengrid\Contracts\CalendarWidgetContract;
use Filament\Actions\EditAction as BaseEditAction;

final class EditAction extends BaseEditAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->model(fn (CalendarWidgetContract $livewire): ?string => $livewire->getModel());

        $this->record(fn (CalendarWidgetContract $livewire) => $livewire->getRecord());

        $this->schema(fn (CalendarWidgetContract $livewire): array => $livewire->getFormSchema());

        $this->visible(fn (CalendarWidgetContract $livewire): bool => filled($livewire->getModel()) && filled($livewire->getFormSchema()));

        $this->after(fn (CalendarWidgetContract $livewire): mixed => $livewire->refreshCalendar());
    }
}
