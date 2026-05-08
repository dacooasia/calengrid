<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Actions;

use Dacoo\Calengrid\Contracts\CalendarWidgetContract;
use Filament\Actions\ViewAction as BaseViewAction;

final class ViewAction extends BaseViewAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->model(fn (CalendarWidgetContract $livewire): ?string => $livewire->getModel());

        $this->record(fn (CalendarWidgetContract $livewire) => $livewire->getRecord());

        $this->schema(fn (CalendarWidgetContract $livewire): array => $livewire->getFormSchema());

        $this->visible(fn (CalendarWidgetContract $livewire): bool => filled($livewire->getModel()) && filled($livewire->getFormSchema()));

        $this->extraModalFooterActions(fn (CalendarWidgetContract $livewire): array => array_values(array_filter([
            $livewire->editAction(),
            $livewire->deleteAction(),
        ])));
    }
}
