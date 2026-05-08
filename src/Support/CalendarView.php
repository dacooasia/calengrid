<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Support;

enum CalendarView: string
{
    case Month = 'month';
    case Week = 'week';
    case Day = 'day';
}
