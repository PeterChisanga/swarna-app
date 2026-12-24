<?php

/*
 * Plant settings used by the Crushing section.
 *
 * Shift boundaries follow the demonstration boundaries used in the mockup
 * (Day 06:00-18:00, Night otherwise). Change them here once the plant
 * confirms the real boundaries. Format: HH:MM (24 h).
 */
return [
    'day_shift_start' => '08:00',
    'day_shift_end'   => '18:00',
    'open_report_max_hours' => 14,
    'mill_down_after_minutes' => 30,
];
