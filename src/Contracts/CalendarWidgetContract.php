<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Contracts;

use Dacoo\Calengrid\Actions\{CreateAction, DeleteAction, EditAction, ViewAction};
use Illuminate\Database\Eloquent\Model;

interface CalendarWidgetContract
{
    public function getModel(): ?string;

    public function getRecord(): ?Model;

    /**
     * @return array<int, mixed>
     */
    public function getFormSchema(): array;

    public function refreshCalendar(): void;

    public function createAction(): CreateAction;

    public function viewAction(): ViewAction;

    public function editAction(): EditAction;

    public function deleteAction(): DeleteAction;

    public function clearCalendarRecord(): void;
}
