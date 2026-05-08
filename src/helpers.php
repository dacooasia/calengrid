<?php

declare(strict_types=1);

namespace Dacoo\Calengrid;

if (! function_exists('Dacoo\Calengrid\merge_calendar_config')) {
    /**
     * Merge nested calendar configuration without duplicating scalar values.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    function merge_calendar_config(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = merge_calendar_config($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }
}
