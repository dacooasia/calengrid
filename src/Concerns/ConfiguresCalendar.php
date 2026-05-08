<?php

declare(strict_types=1);

namespace Dacoo\Calengrid\Concerns;

use Dacoo\Calengrid\CalendarPlugin;

use function Dacoo\Calengrid\merge_calendar_config;

trait ConfiguresCalendar
{
    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCalendarOptions(): array
    {
        $plugin = CalendarPlugin::get();

        return merge_calendar_config([
            'locale' => $plugin->getLocale(),
            'timeZone' => $plugin->getTimezone(),
            'timeLabelFormat' => config('calengrid.time_label_format', 'HH:mm'),
            'editable' => $plugin->isEditable(),
            'selectable' => $plugin->isSelectable(),
            'initialView' => (string) config('calengrid.initial_view', 'month'),
            'firstDay' => (int) config('calengrid.first_day', 1),
            'nowIndicator' => (bool) config('calengrid.now_indicator', true),
        ], merge_calendar_config($plugin->getConfig(), $this->config()));
    }
}
