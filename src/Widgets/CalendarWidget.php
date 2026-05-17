<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Widgets;

use Dacoo\Calengrid\Concerns\RendersCalendar;
use Dacoo\Calengrid\Contracts\CalendarWidgetContract;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;

final class CalendarWidget extends Widget implements CalendarWidgetContract, HasActions, HasSchemas
{
    use RendersCalendar;

    protected string $view = 'calengrid::widgets.calendar';

    protected int|string|array $columnSpan = 'full';
}
